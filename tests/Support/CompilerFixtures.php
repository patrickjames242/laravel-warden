<?php

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Warrant\HasWarrantSchema;
use Warrant\Schema\Abilities\Ability;
use Warrant\Schema\Conditions\Global\GlobalCondition;
use Warrant\Schema\Conditions\Global\GlobalConditionContext;
use Warrant\Schema\Conditions\Row\RowCondition;
use Warrant\Schema\Conditions\Row\RowConditionContext;
use Warrant\Schema\Types\Classes\ModelSchema;

/**
 * A tiny user carrying just a role, enough for the fake conditions below.
 */
final class CompilerTestUser implements Authenticatable
{
    public function __construct(public ?string $role = null) {}

    public function getAuthIdentifierName(): string { return 'id'; }
    public function getAuthIdentifier(): mixed { return $this->role; }
    public function getAuthPasswordName(): string { return 'password'; }
    public function getAuthPassword(): ?string { return null; }
    public function getRememberToken(): ?string { return null; }
    public function setRememberToken($value): void {}
    public function getRememberTokenName(): ?string { return null; }
}

/**
 * The row the fake schema below is about. The compiler derives the target's SQL
 * identity from this — `docs.id` — rather than being handed it, so the fake needs
 * a model even though the fixtures are a bare `DB::table('docs')`.
 */
final class CompilerDocModel extends EloquentModel
{
    use HasWarrantSchema;

    protected $table = 'docs';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public static function warrantSchema(): string
    {
        return CompilerDocSchema::class;
    }
}

/**
 * The schema the compiler tests compile against:
 *  - abilities: view, edit, delete, publish
 *  - is_teacher   (row)            : id = "teacher:{role}"
 *  - is_owner(id) (row, argument)  : id = argument
 *  - is_admin     (global, bool)   : role === 'admin'
 */
final class CompilerDocSchema extends ModelSchema
{
    public const model = CompilerDocModel::class;

    #[Ability] public const VIEW = 'view';
    #[Ability] public const EDIT = 'edit';
    #[Ability] public const DELETE = 'delete';
    #[Ability] public const PUBLISH = 'publish';

    #[RowCondition]
    public function isTeacher(RowConditionContext $c): Builder
    {
        return $c->query->whereRaw("{$c->column('id')} = ?", ["teacher:{$c->user->role}"]);
    }

    #[RowCondition]
    public function isOwner(RowConditionContext $c, mixed $id): Builder
    {
        return $c->query->whereRaw("{$c->column('id')} = ?", [$id]);
    }

    /** Matches a row whose id equals the (context- or literal-supplied) argument. */
    #[RowCondition]
    public function idIs(RowConditionContext $c, mixed $id): Builder
    {
        return $c->query->whereRaw("{$c->column('id')} = ?", [$id]);
    }

    /**
     * Like id_is, but a null argument means "match every row": the condition, not
     * the compiler, decides what an absent @context key means. It has to say so
     * with a literal true, since returning the query untouched is an error (see
     * adds_nothing).
     */
    #[RowCondition]
    public function idIsOptional(RowConditionContext $c, mixed $id = null): Builder|bool
    {
        return $id === null ? true : $c->query->whereRaw("{$c->column('id')} = ?", [$id]);
    }

    /** Returns its query without adding anything, which is always an error. */
    #[RowCondition]
    public function addsNothing(RowConditionContext $c): Builder
    {
        return $c->query;
    }

    /** Reads the ambient context bag directly, with no @context argument in the rule. */
    #[RowCondition]
    public function ctxIdIs(RowConditionContext $c): Builder
    {
        return $c->query->whereRaw("{$c->column('id')} = ?", [$c->context['doc_id'] ?? '__missing__']);
    }

    #[GlobalCondition]
    public function isAdmin(GlobalConditionContext $c): bool
    {
        return $c->user->role === 'admin';
    }
}
