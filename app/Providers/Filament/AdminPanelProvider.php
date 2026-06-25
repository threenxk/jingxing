<?php

namespace App\Providers\Filament;

use App\Filament\Resources\VideoTaskResource\Pages\CreateVideoTask;
use App\Filament\Resources\VideoTaskResource\Pages\EditVideoTask;
use App\Filament\Resources\PersonalShortDramaAssetResource\Pages\CreatePersonalShortDramaAsset;
use App\Filament\Resources\SharedAssetResource\Pages\CreateSharedAsset;
use App\Filament\Pages\Auth\Login;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->brandName('景行文化')
            ->colors([
                'primary' => Color::Amber,
            ])
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): HtmlString => new HtmlString(<<<'HTML'
                    <style>
                        .fi-simple-layout {
                            min-height: 100vh;
                            background:
                                linear-gradient(rgba(0, 0, 0, 0.42), rgba(0, 0, 0, 0.42)),
                                url('/images/login-bg.png') center / cover no-repeat fixed;
                        }

                        .fi-simple-main {
                            border-radius: 0.75rem;
                            background-color: rgba(255, 255, 255, 0.92);
                            box-shadow: 0 24px 80px rgba(0, 0, 0, 0.28);
                            backdrop-filter: blur(8px);
                        }

                        .dark .fi-simple-main {
                            background-color: rgba(24, 24, 27, 0.9);
                        }
                    </style>
                    HTML),
                scopes: Login::class,
            )
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): HtmlString => new HtmlString(<<<'HTML'
                    <style>
                        .video-task-auto-grid .fi-fo-repeater-items {
                            grid-template-columns: repeat(auto-fill, 300px) !important;
                            align-items: start;
                            justify-content: start;
                        }

                        .video-task-auto-grid .fi-fo-repeater-item {
                            align-self: start;
                        }

                        @media (max-width: 640px) {
                            .video-task-auto-grid .fi-fo-repeater-items {
                                grid-template-columns: minmax(0, min(100%, 300px)) !important;
                            }
                        }
                    </style>
                    HTML),
                scopes: CreateVideoTask::class,
            )
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): HtmlString => new HtmlString(<<<'HTML'
                    <style>
                        .shared-asset-upload-grid .filepond--root {
                            width: 100% !important;
                            min-height: 550px !important;
                        }

                        .shared-asset-upload-grid .filepond--root > .filepond--panel,
                        .shared-asset-upload-grid .filepond--drop-label {
                            min-height: 550px !important;
                        }

                        .shared-asset-upload-grid .filepond--root[data-style-panel-layout='grid'] .filepond--item {
                            width: min(300px, calc(100% - 0.5rem)) !important;
                            max-width: 100% !important;
                        }

                        .shared-asset-upload-grid .filepond--file {
                            padding: 0 !important;
                        }

                        .shared-asset-upload-grid .filepond--file-status {
                            display: none !important;
                        }

                        .shared-asset-upload-grid .filepond--file-info {
                            position: absolute !important;
                            left: 0.5rem !important;
                            top: 0.5rem !important;
                            right: 0.5rem !important;
                            z-index: 4 !important;
                            display: block !important;
                            min-width: 0 !important;
                            margin: 0 !important;
                            padding: 0.25rem 0.4rem !important;
                            border-radius: 0.25rem !important;
                            background: rgb(0 0 0 / 0.56) !important;
                            color: #fff !important;
                            pointer-events: none !important;
                        }

                        .shared-asset-upload-grid .filepond--file-info-main {
                            display: block !important;
                            overflow: hidden !important;
                            width: 100% !important;
                            text-overflow: ellipsis !important;
                            white-space: nowrap !important;
                            font-size: 0.75rem !important;
                            line-height: 1.2 !important;
                        }

                        .shared-asset-upload-grid .filepond--file-info-sub {
                            display: none !important;
                        }

                        .shared-asset-upload-grid .filepond--file-wrapper {
                            overflow: hidden !important;
                        }

                        .shared-asset-upload-grid .filepond--item-panel,
                        .shared-asset-upload-grid .filepond--panel-root {
                            background: transparent !important;
                            box-shadow: none !important;
                        }

                        .shared-asset-upload-grid .filepond--item > .filepond--panel .filepond--panel-bottom {
                            box-shadow: none !important;
                        }

                        .shared-asset-upload-grid .filepond--media-preview-wrapper,
                        .shared-asset-upload-grid .filepond--media-preview,
                        .shared-asset-upload-grid .filepond--media-preview video {
                            width: 100% !important;
                            height: 100% !important;
                        }

                        .shared-asset-upload-grid .filepond--media-preview-wrapper {
                            background: transparent !important;
                        }

                        .shared-asset-upload-grid .filepond--media-preview video {
                            object-fit: contain !important;
                        }

                        @media (max-width: 640px) {
                            .shared-asset-upload-grid .filepond--root[data-style-panel-layout='grid'] .filepond--item {
                                width: calc(100% - 0.5rem) !important;
                            }
                        }
                    </style>
                    HTML),
                scopes: [CreateSharedAsset::class, CreatePersonalShortDramaAsset::class],
            )
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): HtmlString => new HtmlString(<<<'HTML'
                    <style>
                        .fi-resource-edit-record-page.fi-resource-video-tasks .fi-sc-form {
                            width: 100%;
                            max-width: 360px;
                            margin-inline: 0 auto;
                        }
                    </style>
                    HTML),
                scopes: EditVideoTask::class,
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
