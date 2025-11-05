<?php

if (!function_exists('publication')) {
    /**
     * Devuelve la publicación activa o null.
     */
    function publication(): ?\App\Models\Publication
    {
        return app()->bound('active_publication')
            ? app('active_publication')
            : null;
    }
}
