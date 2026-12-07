<?php

namespace App\Models\Concerns;

/**
 * Liga a auditoria (owen-it/laravel-auditing) no model: criação, alteração e exclusão
 * ficam no log, com quem fez. A classe precisa implementar \OwenIt\Auditing\Contracts\Auditable.
 */
trait Auditado
{
    use \OwenIt\Auditing\Auditable;

    /** Como o registro aparece no log; os models sobrescrevem quando o nome não basta */
    public function rotuloAuditoria(): string
    {
        foreach (['nome', 'name', 'hostname', 'key', 'original_name'] as $campo) {
            if (filled($this->getAttribute($campo))) {
                return (string) $this->getAttribute($campo);
            }
        }
        return '#' . $this->getKey();
    }
}
