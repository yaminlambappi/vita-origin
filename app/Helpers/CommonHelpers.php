<?php

if (! function_exists('selected')) {
    /**
     * Check if the given value should be selected.
     *
     * @param  mixed  $value  The value to compare.
     * @param  mixed  $oldValue  The submitted value(s), e.g. old('field').
     * @return string "selected" if the values match, otherwise an empty string.
     */
    function selected($value, $oldValue)
    {
        if (is_array($oldValue)) {
            return in_array($value, $oldValue) ? 'selected' : '';
        }

        return $oldValue == $value ? 'selected' : '';
    }
}

if (! function_exists('milisecond_to_date')) {
    function milisecond_to_date(string $mili)
    {
        return date('Y-m-d H:i:s', (int) ((int) $mili / 1000));
    }
}

if (! function_exists('date_to_milisecond')) {
    function date_to_milisecond(string $date)
    {
        // Date format = Y-m-d H:i:s or Y-m-d
        return strtotime($date) * 1000;
    }
}

if (! function_exists('store_currency')) {
    function store_currency(): string
    {
        try {
            return app(\App\Settings\GeneralSettings::class)->currency ?: 'USD';
        } catch (\Throwable) {
            return 'USD';
        }
    }
}

if (! function_exists('money')) {
    function money(?int $cents, ?string $currency = null): string
    {
        return \App\Support\Money::format($cents, $currency ?? store_currency());
    }
}
