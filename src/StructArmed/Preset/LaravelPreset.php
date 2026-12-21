<?php

declare(strict_types=1);

namespace Algoritma\CodingStandards\StructArmed\Preset;

use Algoritma\CodingStandards\StructArmed\Component;

/**
 * Laravel application layout. Experimental: the component table is a draft, adjust it from structarmed.php
 * (skipRule() with the constants below, or the "components" constructor argument).
 */
final class LaravelPreset extends AbstractPlatformPreset
{
    public const CONTROLLER_MUST_RESIDE_IN_NAMESPACE = 'laravel.controller.must_reside_in_namespace';

    public const MODEL_MUST_RESIDE_IN_NAMESPACE = 'laravel.model.must_reside_in_namespace';

    public const LISTENER_MUST_RESIDE_IN_NAMESPACE = 'laravel.listener.must_reside_in_namespace';

    public const POLICY_MUST_RESIDE_IN_NAMESPACE = 'laravel.policy.must_reside_in_namespace';

    public const FORM_REQUEST_MUST_RESIDE_IN_NAMESPACE = 'laravel.form_request.must_reside_in_namespace';

    public const MIDDLEWARE_MUST_RESIDE_IN_NAMESPACE = 'laravel.middleware.must_reside_in_namespace';

    public function platformName(): string
    {
        return 'laravel';
    }

    protected function platformComponents(): array
    {
        return [
            Component::byAncestor('Controller', ['Illuminate\Routing\Controller', 'App\Http\Controllers\Controller'], '/\\\Http\\\Controllers\\\/'),
            Component::byAncestor('Model', ['Illuminate\Database\Eloquent\Model', 'Illuminate\Foundation\Auth\User'], '/\\\Models\\\/'),
            Component::byName('Listener', '/Listener$/', '/\\\Listeners\\\/'),
            Component::byName('Policy', '/Policy$/', '/\\\Policies\\\/'),
            Component::byAncestor('Form request', ['Illuminate\Foundation\Http\FormRequest'], '/\\\Http\\\Requests\\\/'),
            Component::byName('Middleware', '/Middleware$/', '/\\\Http\\\Middleware\\\/'),
        ];
    }

    protected function platformSourcePaths(): array
    {
        return ['app/'];
    }
}
