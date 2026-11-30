<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Services;

use App\Models\User;
use App\Models\Organization;
use App\Modules\AiCopilot\DTOs\CopilotContext;
use App\Modules\Tenancy\Services\RbacService;
use App\Support\LocaleHelper;
use Illuminate\Http\Request;

/**
 * ContextExtractorService
 *
 * Builds a CopilotContext from the current HTTP request and authenticated user.
 */
class ContextExtractorService
{
    public function __construct(
        private readonly RbacService $rbacService,
    ) {}

    public function extract(Request $request, User $user, ?Organization $organization): CopilotContext
    {
        $permissions = $user->isSuperadmin()
            ? ['*']
            : $this->rbacService->getEffectivePermissions($user, $organization);

        $locale = LocaleHelper::normalize(app()->getLocale())
            ?? LocaleHelper::normalize($user->locale)
            ?? (string) config('localization.default', 'en_IN');

        return new CopilotContext(
            user: $user,
            organization: $organization,
            currentRoute: $request->input('current_route', ''),
            currentUrl: $request->input('current_url', '/dashboard'),
            locale: $locale,
            sessionId: $this->resolveSessionId($request, $user),
            userPermissions: $permissions,
            isSuperadmin: $user->isSuperadmin(),
        );
    }

    private function resolveSessionId(Request $request, User $user): string
    {
        // Use today's date so each day starts a fresh session
        $dateKey = now()->toDateString();
        return md5("copilot_{$user->id}_{$dateKey}");
    }
}
