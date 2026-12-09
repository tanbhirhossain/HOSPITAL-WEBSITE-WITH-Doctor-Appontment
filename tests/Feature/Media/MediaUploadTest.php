<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\DOCTOR\Models\Doctor;

/**
 * The admin uploader posts to /admin/media. A create form parks the file
 * against the signed-in user (HasMedia) under a draft token; an edit
 * form attaches it to the record directly.
 */

it('attaches a photograph to an existing doctor', function () {
    Storage::fake('public');

    $doctor = Doctor::factory()->create();
    $file = UploadedFile::fake()->image('portrait.jpg', 40, 40);

    $this->actingAs(userWithPermissions(['media.upload']))
        ->postJson('/admin/media', [
            'subject_type' => 'doctor',
            'subject_id' => $doctor->id,
            'collection' => 'photo',
            'file' => $file,
        ])
        ->assertCreated()
        ->assertJsonPath('media.collection_name', 'photo')
        ->assertJsonPath('media.file_name', 'portrait.jpg');

    $doctor->refresh();

    expect($doctor->hasMedia('photo'))->toBeTrue();
});

it('parks a draft photograph against the uploading user', function () {
    Storage::fake('public');

    $file = UploadedFile::fake()->image('draft.png', 32, 32);

    $this->actingAs(userWithPermissions(['media.upload']))
        ->postJson('/admin/media', [
            'draft_token' => 'token-abc',
            'collection' => 'photo',
            'file' => $file,
        ])
        ->assertCreated()
        ->assertJsonPath('media.collection_name', 'draft');
});

it('refuses an upload without the permission', function () {
    Storage::fake('public');

    $doctor = Doctor::factory()->create();

    $this->actingAs(userWithPermissions(['dashboard.view']))
        ->postJson('/admin/media', [
            'subject_type' => 'doctor',
            'subject_id' => $doctor->id,
            'collection' => 'photo',
            'file' => UploadedFile::fake()->image('x.jpg', 10, 10),
        ])
        ->assertForbidden();
});
