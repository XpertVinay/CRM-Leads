<?php

namespace App\Providers;

use App\Models\Organization;
use App\Models\User;
use App\Modules\Tenancy\Services\UserAccessTrackingService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use App\Modules\Campaigns\Models\Campaign;
use App\Modules\FollowUps\Models\FollowUp;
use App\Modules\Invoicing\Models\Invoice;
use App\Modules\Invoicing\Services\InvoiceService;
use App\Modules\FollowUps\Services\FollowUpAlertService;
use App\Modules\Tracking\Services\JobTrackingService;
use App\Modules\Analytics\Livewire\AttributionReportView;
use App\Modules\Analytics\Livewire\FunnelVelocityDashboard;
use App\Modules\Analytics\Services\DashboardMetricsService;
use App\Modules\Analytics\Services\FunnelMetricsCalculator;
use App\Modules\Analytics\Services\ProductivityMetricsService;
use App\Modules\Analytics\Services\ROASAggregator;
use App\Modules\Analytics\Services\WhatsAppHealthService;
use App\Modules\Campaigns\Services\CampaignMetricsService;
use App\Modules\Communications\WhatsApp\Adapters\MetaGraphApiClient;
use App\Modules\Compliance\Services\AuditService;
use App\Modules\Compliance\Services\GdprComplianceService;
use App\Modules\Communications\WhatsApp\Livewire\TemplateSelector;
use App\Modules\Communications\WhatsApp\Livewire\WhatsAppChatWidget;
use App\Modules\Communications\WhatsApp\Models\WhatsAppAccount;
use App\Modules\Communications\WhatsApp\Models\WhatsAppConversation;
use App\Modules\Communications\WhatsApp\Services\CoexistenceService;
use App\Modules\Communications\WhatsApp\Services\ConsentService;
use App\Modules\Communications\WhatsApp\Services\WindowEnforcementService;
use App\Modules\CustomFields\Livewire\CustomFieldManager;
use App\Modules\CustomFields\Models\CustomFieldDefinition;
use App\Modules\CustomFields\Services\CustomFieldRegistry;
use App\Modules\CustomFields\Services\CustomFieldValidationService;
use App\Modules\Leads\Livewire\ConvertLeadWizard;
use App\Modules\Leads\Livewire\LeadDetailModal;
use App\Modules\Leads\Livewire\LeadInboxTable;
use App\Modules\Leads\Models\Lead;
use App\Modules\Leads\Services\LeadAssignmentService;
use App\Modules\Leads\Services\LeadConversionService;
use App\Modules\Leads\Services\LeadIngestionService;
use App\Modules\Pipeline\Livewire\AccountList;
use App\Modules\Pipeline\Livewire\ContactCard;
use App\Modules\Pipeline\Livewire\DealKanbanBoard;
use App\Modules\Pipeline\Models\Account;
use App\Modules\Pipeline\Models\Contact;
use App\Modules\Pipeline\Models\Deal;
use App\Modules\Pipeline\Models\Pipeline;
use App\Modules\Pipeline\Services\ActivityTimelineService;
use App\Modules\Pipeline\Services\DealStageTransitionService;
use App\Modules\Pipeline\Services\StaleDealSlaService;
use App\Modules\Tenancy\Context\TenantContext;
use App\Modules\Tenancy\Livewire\OrganizationSwitcher;
use App\Modules\Tenancy\Middleware\AuthorizePermission;
use App\Modules\Tenancy\Middleware\AuthorizeTenantRole;
use App\Modules\Tenancy\Middleware\EnsureTenantContext;
use App\Modules\Tenancy\Services\RbacService;
use App\Modules\Tenancy\Services\TenantProvisioningService;
use App\Modules\Tracking\Livewire\TrackingLinkManager;
use App\Modules\Tracking\Models\TrackingLink;
use App\Modules\Tracking\Services\AttributionCalculationService;
use App\Modules\Tracking\Services\LinkShortenerService;
use App\Policies\AccountPolicy;
use App\Policies\CampaignPolicy;
use App\Policies\ContactPolicy;
use App\Policies\CustomFieldDefinitionPolicy;
use App\Policies\DealPolicy;
use App\Policies\FollowUpPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\LeadPolicy;
use App\Policies\OrganizationPolicy;
use App\Policies\PipelinePolicy;
use App\Policies\TrackingLinkPolicy;
use App\Policies\WhatsAppPolicy;
use App\Modules\Tenancy\Auth\EncryptedEloquentUserProvider;
use App\Support\Security\DataEncrypter;
use DevlupSoft\BlindEncrypter\BlindEncrypterServiceProvider;
use DevlupSoft\BlindEncrypter\Contracts\DataEncrypterInterface;
use DevlupSoft\GeoIpAdapter\GeoIpAdapterServiceProvider;
use DevlupSoft\SafeCsvExporter\SafeCsvExporterServiceProvider;
use DevlupSoft\UaAdapter\UaAdapterServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->register(BlindEncrypterServiceProvider::class);
        $this->app->register(SafeCsvExporterServiceProvider::class);
        $this->app->register(GeoIpAdapterServiceProvider::class);
        $this->app->register(UaAdapterServiceProvider::class);

        $this->app->singleton(DataEncrypter::class);
        $this->app->alias(DataEncrypter::class, DataEncrypterInterface::class);
        $this->app->singleton(TenantContext::class);
        $this->app->singleton(RbacService::class);
        $this->app->singleton(TenantProvisioningService::class);
        $this->app->singleton(CustomFieldRegistry::class);
        $this->app->singleton(CustomFieldValidationService::class);
        $this->app->singleton(LinkShortenerService::class);
        $this->app->singleton(AttributionCalculationService::class);
        $this->app->singleton(LeadAssignmentService::class);
        $this->app->singleton(LeadIngestionService::class);
        $this->app->singleton(LeadConversionService::class);
        $this->app->singleton(ActivityTimelineService::class);
        $this->app->singleton(DealStageTransitionService::class);
        $this->app->singleton(StaleDealSlaService::class);
        $this->app->singleton(MetaGraphApiClient::class);
        $this->app->singleton(WindowEnforcementService::class);
        $this->app->singleton(ConsentService::class);
        $this->app->singleton(CoexistenceService::class);
        $this->app->singleton(AuditService::class);
        $this->app->singleton(GdprComplianceService::class);
        $this->app->singleton(FunnelMetricsCalculator::class);
        $this->app->singleton(ROASAggregator::class);
        $this->app->singleton(ProductivityMetricsService::class);
        $this->app->singleton(WhatsAppHealthService::class);
        $this->app->singleton(CampaignMetricsService::class);
        $this->app->singleton(DashboardMetricsService::class);
        $this->app->singleton(JobTrackingService::class);
        $this->app->singleton(FollowUpAlertService::class);
        $this->app->singleton(InvoiceService::class);
        $this->app->singleton(UserAccessTrackingService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::provider('encrypted-eloquent', function ($app, array $config) {
            return new EncryptedEloquentUserProvider($app['hash'], $config['model']);
        });

        Gate::policy(Organization::class, OrganizationPolicy::class);
        Gate::policy(CustomFieldDefinition::class, CustomFieldDefinitionPolicy::class);
        Gate::policy(TrackingLink::class, TrackingLinkPolicy::class);
        Gate::policy(Lead::class, LeadPolicy::class);
        Gate::policy(Campaign::class, CampaignPolicy::class);
        Gate::policy(FollowUp::class, FollowUpPolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(Account::class, AccountPolicy::class);
        Gate::policy(Contact::class, ContactPolicy::class);
        Gate::policy(Deal::class, DealPolicy::class);
        Gate::policy(Pipeline::class, PipelinePolicy::class);
        Gate::policy(WhatsAppAccount::class, WhatsAppPolicy::class);
        Gate::policy(WhatsAppConversation::class, WhatsAppPolicy::class);

        Gate::define('analytics.view', static function (User $user): bool {
            if ($user->isSuperadmin()) {
                return true;
            }

            $tenant = app(TenantContext::class)->getTenant();

            return $tenant !== null && $user->hasPermissionIn($tenant, 'analytics.view');
        });

        Gate::define('reports.view', static function (User $user): bool {
            if ($user->isSuperadmin()) {
                return true;
            }

            $tenant = app(TenantContext::class)->getTenant();

            return $tenant !== null && $user->hasPermissionIn($tenant, 'reports.view');
        });

        Paginator::defaultView('pagination.crm');

        RateLimiter::for('scheduler-alerts', static function (object $job): Limit {
            $perMinute = max(10, (int) config('scheduler.rate_limit_per_minute', 60));

            return Limit::perMinute($perMinute)->by('org:' . ($job->organizationId ?? 'global'));
        });

        if (class_exists(Livewire::class)) {
            Livewire::addPersistentMiddleware([
                EnsureTenantContext::class,
                AuthorizeTenantRole::class,
                AuthorizePermission::class,
            ]);

            Livewire::component('tenancy.organization-switcher', OrganizationSwitcher::class);
            Livewire::component('custom-fields.custom-field-manager', CustomFieldManager::class);
            Livewire::component('tracking.tracking-link-manager', TrackingLinkManager::class);
            Livewire::component('leads.lead-inbox-table', LeadInboxTable::class);
            Livewire::component('leads.lead-detail-modal', LeadDetailModal::class);
            Livewire::component('leads.convert-lead-wizard', ConvertLeadWizard::class);
            Livewire::component('pipeline.deal-kanban-board', DealKanbanBoard::class);
            Livewire::component('pipeline.account-list', AccountList::class);
            Livewire::component('pipeline.contact-card', ContactCard::class);
            Livewire::component('whatsapp.chat-widget', WhatsAppChatWidget::class);
            Livewire::component('whatsapp.template-selector', TemplateSelector::class);
            Livewire::component('analytics.funnel-velocity-dashboard', FunnelVelocityDashboard::class);
            Livewire::component('analytics.attribution-report-view', AttributionReportView::class);
        }

        Event::listen(Login::class, function (Login $event): void {
            if (! $event->user instanceof User) {
                return;
            }
            try {
                app(UserAccessTrackingService::class)->recordFromRequest(
                    request(),
                    $event->user,
                    'login',
                    'success',
                    'web_session',
                );
            } catch (\Throwable) {
                // Never block authentication on access logging
            }
        });

        Event::listen(Failed::class, function (Failed $event): void {
            try {
                $user = $event->user instanceof User ? $event->user : null;
                $email = is_string($event->credentials['email'] ?? null) ? $event->credentials['email'] : null;

                app(UserAccessTrackingService::class)->recordFromRequest(
                    request(),
                    $user,
                    'login_failed',
                    'failed',
                    'web_session',
                    [
                        'user_email' => $email,
                        'identifier_type' => 'email',
                        'identifier_value' => $email ?? 'unknown',
                    ],
                );
            } catch (\Throwable) {
                // Never block authentication on access logging
            }
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if (! $event->user instanceof User) {
                return;
            }
            try {
                app(UserAccessTrackingService::class)->recordFromRequest(
                    request(),
                    $event->user,
                    'logout',
                    'success',
                    'web_session',
                );
            } catch (\Throwable) {
                // Never block logout on access logging
            }
        });
    }
}
