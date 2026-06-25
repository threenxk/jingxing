<?php

namespace Tests\Feature;

use App\Filament\Resources\SharedAssetFolderResource;
use App\Filament\Resources\SharedAssetFolderResource\Pages\CreateSharedAssetFolder;
use App\Filament\Resources\PersonalShortDramaAssetResource;
use App\Filament\Resources\PersonalShortDramaAssetResource\Pages\CreatePersonalShortDramaAsset;
use App\Filament\Resources\PersonalShortDramaAssetResource\Pages\ListPersonalShortDramaAssets;
use App\Filament\Resources\SharedAssetResource;
use App\Filament\Resources\SharedAssetResource\Pages\CreateSharedAsset;
use App\Filament\Resources\SharedAssetResource\Pages\ListSharedAssets;
use App\Filament\Resources\UserResource;
use App\Models\SharedAsset;
use App\Models\SharedAssetFolder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SharedAssetTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_asset_schema_and_user_permissions_are_created(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'is_super_admin',
            'can_manage_shared_assets',
        ]));

        $this->assertTrue(Schema::hasColumns('shared_asset_folders', [
            'created_by',
            'name',
            'description',
        ]));

        $this->assertTrue(Schema::hasColumns('shared_assets', [
            'shared_asset_folder_id',
            'uploaded_by',
            'name',
            'file_path',
            'asset_type',
        ]));
    }

    public function test_all_users_can_view_and_upload_but_only_managers_can_edit_or_delete(): void
    {
        $folder = SharedAssetFolder::create(['name' => '鍏叡绱犳潗']);
        $uploader = User::factory()->create();
        $manager = User::factory()->create(['can_manage_shared_assets' => true]);
        $asset = $this->createAsset($folder, $uploader);

        $this->actingAs($uploader);

        $this->assertTrue(SharedAssetResource::canViewAny());
        $this->assertTrue(SharedAssetResource::canCreate());
        $this->assertTrue(SharedAssetResource::canEdit($asset));
        $this->assertTrue(SharedAssetResource::canDelete($asset));
        $this->assertTrue(SharedAssetFolderResource::canAccess());

        $this->actingAs($manager);

        $this->assertFalse(SharedAssetResource::canEdit($asset));
        $this->assertFalse(SharedAssetResource::canDelete($asset));
        $this->assertTrue(SharedAssetFolderResource::canAccess());
    }

    public function test_other_users_cannot_edit_shared_assets_but_super_admin_can(): void
    {
        $folder = SharedAssetFolder::create(['name' => 'Permission materials']);
        $uploader = User::factory()->create();
        $otherUser = User::factory()->create();
        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        $asset = $this->createAsset($folder, $uploader);

        $this->actingAs($otherUser);

        $this->assertTrue(SharedAssetResource::canView($asset));
        $this->assertFalse(SharedAssetResource::canEdit($asset));
        $this->assertFalse(SharedAssetResource::canDelete($asset));

        $this->actingAs($superAdmin);

        $this->assertTrue(SharedAssetResource::canView($asset));
        $this->assertTrue(SharedAssetResource::canEdit($asset));
        $this->assertTrue(SharedAssetResource::canDelete($asset));
    }

    public function test_shared_asset_edit_and_delete_actions_are_hidden_for_non_uploaders(): void
    {
        $folder = SharedAssetFolder::create(['name' => 'Action permissions']);
        $uploader = User::factory()->create();
        $otherUser = User::factory()->create();
        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        $asset = $this->createAsset($folder, $uploader);

        Livewire::actingAs($uploader)
            ->test(ListSharedAssets::class)
            ->assertTableActionVisible('edit', $asset)
            ->assertTableActionVisible('delete', $asset);

        Livewire::actingAs($otherUser)
            ->test(ListSharedAssets::class)
            ->assertTableActionHidden('edit', $asset)
            ->assertTableActionHidden('delete', $asset);

        Livewire::actingAs($superAdmin)
            ->test(ListSharedAssets::class)
            ->assertTableActionVisible('edit', $asset)
            ->assertTableActionVisible('delete', $asset);
    }

    public function test_users_can_manage_only_their_own_shared_asset_folders_and_super_admin_can_manage_all(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $superAdmin = User::factory()->create(['is_super_admin' => true]);

        $ownFolder = SharedAssetFolder::create([
            'created_by' => $owner->id,
            'name' => 'Owner folder',
        ]);
        $otherFolder = SharedAssetFolder::create([
            'created_by' => $otherUser->id,
            'name' => 'Other folder',
        ]);
        $unownedFolder = SharedAssetFolder::create(['name' => 'Legacy folder']);

        $this->actingAs($owner);

        $this->assertTrue(SharedAssetFolderResource::getEloquentQuery()->whereKey($ownFolder)->exists());
        $this->assertFalse(SharedAssetFolderResource::getEloquentQuery()->whereKey($otherFolder)->exists());
        $this->assertFalse(SharedAssetFolderResource::getEloquentQuery()->whereKey($unownedFolder)->exists());
        $this->assertTrue(SharedAssetFolderResource::canEdit($ownFolder));
        $this->assertTrue(SharedAssetFolderResource::canDelete($ownFolder));
        $this->assertFalse(SharedAssetFolderResource::canEdit($otherFolder));
        $this->assertFalse(SharedAssetFolderResource::canDelete($otherFolder));
        $this->assertFalse(SharedAssetFolderResource::canEdit($unownedFolder));
        $this->assertFalse(SharedAssetFolderResource::canDelete($unownedFolder));

        $this->actingAs($superAdmin);

        $this->assertTrue(SharedAssetFolderResource::getEloquentQuery()->whereKey($ownFolder)->exists());
        $this->assertTrue(SharedAssetFolderResource::getEloquentQuery()->whereKey($otherFolder)->exists());
        $this->assertTrue(SharedAssetFolderResource::getEloquentQuery()->whereKey($unownedFolder)->exists());
        $this->assertTrue(SharedAssetFolderResource::canEdit($ownFolder));
        $this->assertTrue(SharedAssetFolderResource::canDelete($ownFolder));
        $this->assertTrue(SharedAssetFolderResource::canEdit($otherFolder));
        $this->assertTrue(SharedAssetFolderResource::canDelete($otherFolder));
        $this->assertTrue(SharedAssetFolderResource::canEdit($unownedFolder));
        $this->assertTrue(SharedAssetFolderResource::canDelete($unownedFolder));
    }

    public function test_creating_shared_asset_folder_records_current_user(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(CreateSharedAssetFolder::class)
            ->fillForm([
                'name' => 'My materials',
                'description' => 'Owned folder',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('shared_asset_folders', [
            'created_by' => $user->id,
            'name' => 'My materials',
        ]);
    }

    public function test_only_super_admin_can_manage_users(): void
    {
        $regularUser = User::factory()->create();
        $superAdmin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($regularUser);
        $this->assertFalse(UserResource::canAccess());

        $this->actingAs($superAdmin);
        $this->assertTrue(UserResource::canAccess());
        $this->assertFalse(UserResource::canDelete($superAdmin));
        $this->assertTrue(UserResource::canDelete($regularUser));
    }

    public function test_folder_with_assets_cannot_be_deleted(): void
    {
        $manager = User::factory()->create(['can_manage_shared_assets' => true]);
        $folder = SharedAssetFolder::create(['name' => '在用文件夹']);
        $folder->forceFill(['created_by' => $manager->id])->save();
        $asset = $this->createAsset($folder, $manager);

        $this->actingAs($manager);

        $this->assertFalse(SharedAssetFolderResource::canDelete($folder));

        $asset->delete();

        $this->assertTrue(SharedAssetFolderResource::canDelete($folder));
    }

    public function test_deleting_an_asset_removes_its_public_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('shared-assets/1/test.txt', 'shared content');

        $folder = SharedAssetFolder::create(['name' => '鏂囨湰绱犳潗']);
        $user = User::factory()->create();
        $asset = $this->createAsset($folder, $user, 'shared-assets/1/test.txt');

        $asset->delete();

        Storage::disk('public')->assertMissing('shared-assets/1/test.txt');
    }

    public function test_preview_type_is_derived_from_asset_and_mime_type(): void
    {
        $asset = new SharedAsset(['asset_type' => 'image', 'mime_type' => 'image/png']);
        $this->assertSame('image', $asset->previewType());

        $asset->fill(['asset_type' => 'video', 'mime_type' => 'video/mp4']);
        $this->assertSame('video', $asset->previewType());

        $asset->fill(['asset_type' => 'document', 'mime_type' => 'application/pdf']);
        $this->assertSame('pdf', $asset->previewType());

        $asset->fill(['asset_type' => 'document', 'mime_type' => 'text/plain']);
        $this->assertSame('text', $asset->previewType());

        $asset->fill([
            'asset_type' => 'document',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
        $this->assertSame('download-only', $asset->previewType());
    }

    public function test_folder_tabs_filter_assets_and_show_counts(): void
    {
        $user = User::factory()->create();
        $folderOne = SharedAssetFolder::create(['name' => '鍥剧墖绱犳潗']);
        $folderTwo = SharedAssetFolder::create(['name' => '瑙嗛绱犳潗']);
        $assetOne = $this->createAsset($folderOne, $user, 'shared-assets/image.txt');
        $this->createAsset($folderTwo, $user, 'shared-assets/video.txt');

        $this->actingAs($user);

        $tabs = app(ListSharedAssets::class)->getTabs();

        $this->assertArrayHasKey('all', $tabs);
        $this->assertArrayHasKey('folder-' . $folderOne->id, $tabs);
        $this->assertArrayHasKey('folder-' . $folderTwo->id, $tabs);

        $filteredIds = $tabs['folder-' . $folderOne->id]
            ->modifyQuery(SharedAsset::query())
            ->pluck('id')
            ->all();

        $this->assertSame([$assetOne->id], $filteredIds);
    }

    public function test_view_and_download_require_login_and_work_for_authenticated_users(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('shared-assets/preview.txt', 'preview content');

        $folder = SharedAssetFolder::create(['name' => '可预览文档']);
        $user = User::factory()->create();
        $asset = $this->createAsset($folder, $user, 'shared-assets/preview.txt');

        $viewUrl = route('filament.admin.resources.shared-assets.view', ['record' => $asset]);
        $downloadUrl = route('shared-assets.download', $asset);

        $this->get($viewUrl)->assertRedirect();
        $this->get($downloadUrl)->assertRedirect();

        $this->actingAs($user);

        $this->get($viewUrl)
            ->assertOk()
            ->assertSee('素材预览')
            ->assertSee('preview.txt');

        $this->get($downloadUrl)
            ->assertOk()
            ->assertDownload('test.txt');
    }

    public function test_download_returns_not_found_when_file_is_missing(): void
    {
        Storage::fake('public');

        $folder = SharedAssetFolder::create(['name' => '缂哄け鏂囦欢']);
        $user = User::factory()->create();
        $asset = $this->createAsset($folder, $user, 'shared-assets/missing.txt');

        $this->actingAs($user)
            ->get(route('shared-assets.download', $asset))
            ->assertNotFound();
    }

    public function test_multiple_assets_can_be_uploaded_as_independent_records(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $folder = SharedAssetFolder::create(['name' => '批量素材']);
        $assetCountBeforeUpload = SharedAsset::count();

        Livewire::actingAs($user)
            ->test(CreateSharedAsset::class)
            ->fillForm([
                'shared_asset_folder_id' => $folder->id,
                'file_path' => [
                    UploadedFile::fake()->create('poster.png', 10, 'image/png'),
                    UploadedFile::fake()->create('promo.mp4', 100, 'video/mp4'),
                    UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
                ],
                'description' => '批量上传说明',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(SharedAssetResource::getUrl('index'));

        $this->assertSame($assetCountBeforeUpload + 3, SharedAsset::count());
        $this->assertDatabaseHas('shared_assets', [
            'shared_asset_folder_id' => $folder->id,
            'uploaded_by' => $user->id,
            'name' => 'poster',
            'original_file_name' => 'poster.png',
            'description' => '批量上传说明',
        ]);
        $this->assertDatabaseHas('shared_assets', [
            'shared_asset_folder_id' => $folder->id,
            'uploaded_by' => $user->id,
            'name' => 'promo',
            'original_file_name' => 'promo.mp4',
            'description' => '批量上传说明',
        ]);
        $this->assertDatabaseHas('shared_assets', [
            'shared_asset_folder_id' => $folder->id,
            'uploaded_by' => $user->id,
            'name' => 'notes',
            'original_file_name' => 'notes.txt',
            'description' => '批量上传说明',
        ]);
    }
    public function test_shared_asset_resource_only_uses_shared_folders(): void
    {
        $employee = User::factory()->create();
        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        $sharedFolder = SharedAssetFolder::create([
            'created_by' => $superAdmin->id,
            'name' => 'Shared folder scope',
        ]);
        $legacyFolder = SharedAssetFolder::create(['name' => 'Legacy shared folder']);
        $personalFolder = SharedAssetFolder::create([
            'created_by' => $employee->id,
            'name' => 'Personal folder',
        ]);
        $sharedAsset = $this->createAsset($sharedFolder, $employee, 'shared-assets/shared-only.txt');
        $legacyAsset = $this->createAsset($legacyFolder, $employee, 'shared-assets/legacy-only.txt');
        $personalAsset = $this->createAsset($personalFolder, $employee, 'shared-assets/personal-only.txt');

        $this->actingAs($employee);

        $tabs = app(ListSharedAssets::class)->getTabs();

        $this->assertArrayHasKey('folder-' . $sharedFolder->id, $tabs);
        $this->assertArrayHasKey('folder-' . $legacyFolder->id, $tabs);
        $this->assertArrayNotHasKey('folder-' . $personalFolder->id, $tabs);
        $this->assertTrue(SharedAssetResource::getEloquentQuery()->whereKey($sharedAsset)->exists());
        $this->assertTrue(SharedAssetResource::getEloquentQuery()->whereKey($legacyAsset)->exists());
        $this->assertFalse(SharedAssetResource::getEloquentQuery()->whereKey($personalAsset)->exists());
    }

    public function test_personal_short_drama_assets_are_limited_to_current_user(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        $ownFolder = SharedAssetFolder::create([
            'created_by' => $owner->id,
            'name' => 'Owner personal limited',
        ]);
        $otherFolder = SharedAssetFolder::create([
            'created_by' => $otherUser->id,
            'name' => 'Other personal limited',
        ]);
        $sharedFolder = SharedAssetFolder::create([
            'created_by' => $superAdmin->id,
            'name' => 'Shared folder limited',
        ]);
        $ownAsset = $this->createAsset($ownFolder, $owner, 'shared-assets/owner-personal.txt');
        $otherAsset = $this->createAsset($otherFolder, $otherUser, 'shared-assets/other-personal.txt');
        $sharedAsset = $this->createAsset($sharedFolder, $owner, 'shared-assets/shared-personal-test.txt');

        $this->actingAs($owner);

        $this->assertTrue(PersonalShortDramaAssetResource::canView($ownAsset));
        $this->assertTrue(PersonalShortDramaAssetResource::canEdit($ownAsset));
        $this->assertFalse(PersonalShortDramaAssetResource::canView($otherAsset));
        $this->assertFalse(PersonalShortDramaAssetResource::canEdit($otherAsset));
        $this->assertFalse(PersonalShortDramaAssetResource::canView($sharedAsset));
        $this->assertTrue(PersonalShortDramaAssetResource::getEloquentQuery()->whereKey($ownAsset)->exists());
        $this->assertFalse(PersonalShortDramaAssetResource::getEloquentQuery()->whereKey($otherAsset)->exists());
        $this->assertFalse(PersonalShortDramaAssetResource::getEloquentQuery()->whereKey($sharedAsset)->exists());

        $tabs = app(ListPersonalShortDramaAssets::class)->getTabs();

        $this->assertArrayHasKey('all', $tabs);
        $this->assertArrayHasKey('folder-' . $ownFolder->id, $tabs);
        $this->assertArrayNotHasKey('folder-' . $otherFolder->id, $tabs);

        $this->actingAs($superAdmin);

        $this->assertTrue(PersonalShortDramaAssetResource::canView($ownAsset));
        $this->assertTrue(PersonalShortDramaAssetResource::canEdit($ownAsset));
        $this->assertTrue(PersonalShortDramaAssetResource::canDelete($otherAsset));
    }

    public function test_super_admin_personal_assets_use_employee_tabs(): void
    {
        $owner = User::factory()->create(['name' => 'Owner User']);
        $otherUser = User::factory()->create(['name' => 'Other User']);
        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        $ownerFolder = SharedAssetFolder::create(['created_by' => $owner->id, 'name' => 'Owner personal tabs']);
        $otherFolder = SharedAssetFolder::create(['created_by' => $otherUser->id, 'name' => 'Other personal tabs']);
        $ownerAsset = $this->createAsset($ownerFolder, $owner, 'shared-assets/owner-tab.txt');
        $this->createAsset($otherFolder, $otherUser, 'shared-assets/other-tab.txt');

        $this->actingAs($superAdmin);

        $tabs = app(ListPersonalShortDramaAssets::class)->getTabs();

        $this->assertArrayHasKey('all', $tabs);
        $this->assertArrayHasKey('user-' . $owner->id, $tabs);
        $this->assertArrayHasKey('user-' . $otherUser->id, $tabs);

        $filteredIds = $tabs['user-' . $owner->id]
            ->modifyQuery(SharedAsset::query())
            ->pluck('id')
            ->all();

        $this->assertSame([$ownerAsset->id], $filteredIds);
    }

    public function test_personal_asset_download_is_restricted_to_owner_and_super_admin(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('shared-assets/personal-download.txt', 'personal content');

        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        $folder = SharedAssetFolder::create([
            'created_by' => $owner->id,
            'name' => 'Owner personal download',
        ]);
        $asset = $this->createAsset($folder, $owner, 'shared-assets/personal-download.txt');
        $downloadUrl = route('shared-assets.download', $asset);

        $this->actingAs($otherUser);
        $this->get($downloadUrl)->assertForbidden();

        $this->actingAs($owner);
        $this->get($downloadUrl)->assertOk()->assertDownload('test.txt');

        $this->actingAs($superAdmin);
        $this->get($downloadUrl)->assertOk()->assertDownload('test.txt');
    }

    public function test_multiple_personal_assets_can_be_uploaded_as_independent_records(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $folder = SharedAssetFolder::create([
            'created_by' => $user->id,
            'name' => 'Personal batch upload folder',
        ]);
        $assetCountBeforeUpload = SharedAsset::count();

        Livewire::actingAs($user)
            ->test(CreatePersonalShortDramaAsset::class)
            ->fillForm([
                'shared_asset_folder_id' => $folder->id,
                'file_path' => [
                    UploadedFile::fake()->create('scene.png', 10, 'image/png'),
                    UploadedFile::fake()->create('clip.mp4', 100, 'video/mp4'),
                ],
                'description' => 'Personal batch upload',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(PersonalShortDramaAssetResource::getUrl('index'));

        $this->assertSame($assetCountBeforeUpload + 2, SharedAsset::count());
        $this->assertDatabaseHas('shared_assets', [
            'shared_asset_folder_id' => $folder->id,
            'uploaded_by' => $user->id,
            'name' => 'scene',
            'original_file_name' => 'scene.png',
            'description' => 'Personal batch upload',
        ]);
        $this->assertDatabaseHas('shared_assets', [
            'shared_asset_folder_id' => $folder->id,
            'uploaded_by' => $user->id,
            'name' => 'clip',
            'original_file_name' => 'clip.mp4',
            'description' => 'Personal batch upload',
        ]);
    }

    public function test_super_admin_can_delete_any_folder_with_assets(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('shared-assets/folder-delete.txt', 'folder asset');

        $owner = User::factory()->create();
        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        $folder = SharedAssetFolder::create([
            'created_by' => $owner->id,
            'name' => 'Folder super delete',
        ]);
        $asset = $this->createAsset($folder, $owner, 'shared-assets/folder-delete.txt');

        $this->actingAs($superAdmin);

        $this->assertTrue(SharedAssetFolderResource::canEdit($folder));
        $this->assertTrue(SharedAssetFolderResource::canDelete($folder));

        SharedAssetFolderResource::deleteAssetsBeforeDeleting($folder);
        $folder->delete();

        $this->assertDatabaseMissing('shared_assets', ['id' => $asset->id]);
        $this->assertDatabaseMissing('shared_asset_folders', ['id' => $folder->id]);
        Storage::disk('public')->assertMissing('shared-assets/folder-delete.txt');
    }

    private function createAsset(
        SharedAssetFolder $folder,
        User $user,
        string $path = 'shared-assets/test.txt',
    ): SharedAsset {
        return SharedAsset::create([
            'shared_asset_folder_id' => $folder->id,
            'uploaded_by' => $user->id,
            'name' => '娴嬭瘯绱犳潗',
            'file_path' => $path,
            'original_file_name' => 'test.txt',
            'mime_type' => 'text/plain',
            'file_size' => 10,
            'asset_type' => 'document',
        ]);
    }
}
