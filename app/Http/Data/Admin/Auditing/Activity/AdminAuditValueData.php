<?php

namespace App\Http\Data\Admin\Auditing\Activity;

use App\Core\Domains\Auditing\Changes\Tokens\NotInAudit;
use App\Core\Domains\Auditing\Contracts\LinkableAuditModel;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use JsonException;
use Spatie\LaravelData\Data;

class AdminAuditValueData extends Data
{
    public function __construct(
        public string $text,
        public ?string $href,
        public string $kind,
    ) {}

    /**
     * @throws JsonException
     */
    public static function fromValue(mixed $value): self
    {
        if ($value instanceof NotInAudit) {
            return new self(text: 'Unset', href: null, kind: 'unset');
        }

        if ($value === null) {
            return new self(text: 'Null', href: null, kind: 'null');
        }

        if (is_bool($value)) {
            return new self(text: $value ? 'True' : 'False', href: null, kind: 'boolean');
        }

        if ($value instanceof LinkableAuditModel) {
            return new self(
                text: $value->getActivitySubjectName() ?? ($value instanceof Model ? class_basename($value).' #'.$value->getKey() : 'Unknown'),
                href: $value->getActivitySubjectLink(),
                kind: 'link',
            );
        }

        if ($value instanceof Model) {
            return new self(
                text: class_basename($value).' #'.$value->getKey(),
                href: null,
                kind: 'value',
            );
        }

        if ($value instanceof DateTimeInterface) {
            return new self(text: $value->format(DATE_ATOM), href: null, kind: 'value');
        }

        if ($value instanceof BackedEnum) {
            return new self(text: (string) $value->value, href: null, kind: 'value');
        }

        if ($value instanceof Arrayable) {
            $value = $value->toArray();
        }

        if (is_scalar($value)) {
            return new self(text: (string) $value, href: null, kind: 'value');
        }

        return new self(
            text: json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            href: null,
            kind: 'value',
        );
    }
}
