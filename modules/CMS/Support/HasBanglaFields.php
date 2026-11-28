<?php

namespace Modules\CMS\Support;

/** Models with name/role/bio plus optional name_bn/role_bn/bio_bn editable in the admin. */
trait HasBanglaFields
{
    /** The Bangla value on /bn pages when one is entered, otherwise the English one. */
    public function loc(string $field): ?string
    {
        if (app()->getLocale() === 'bn' && filled($this->{$field.'_bn'} ?? null)) {
            return $this->{$field.'_bn'};
        }

        return $this->{$field};
    }
}
