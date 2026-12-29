<?php

declare(strict_types=1);

namespace App\Traits;

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use App\Models\SmGoogleDriveSetting;
use Log;

trait Gdrive
{
    private $drive;

    /**
     * Initialize Google Drive Service using System Settings
     */
    public function initGdrive()
    {
        try {
            $setting = SmGoogleDriveSetting::where('school_id', auth()->check() ? auth()->user()->school_id : 1)->first();
            
            if (!$setting || !$setting->client_id || !$setting->client_secret || !$setting->refresh_token) {
                Log::error("Google Drive Settings missing.");
                return false;
            }

            $googleClient = new Client();
            $googleClient->setClientId($setting->client_id);
            $googleClient->setClientSecret($setting->client_secret);
            $googleClient->refreshToken($setting->refresh_token);

            if ($googleClient->isAccessTokenExpired()) {
                $googleClient->fetchAccessTokenWithRefreshToken($setting->refresh_token);
            }

            $this->drive = new Drive($googleClient);
            return true;
        } catch (\Exception $e) {
            Log::error("Gdrive initialization failed: " . $e->getMessage());
            return false;
        }
    }

    public function getDrive()
    {
        if (!$this->drive) {
            $this->initGdrive();
        }

        if (!$this->drive) return null;

        $query = "mimeType='application/vnd.google-apps.folder' and 'root' in parents and trashed=false";
        $optParams = [
            'fields' => 'files(id,name)',
            'q' => $query,
            'supportsAllDrives' => true,
            'includeItemsFromAllDrives' => true,
        ];

        return $this->drive->files->listFiles($optParams);
    }

    public function createFile($file, $parent_id = null)
    {
        if (!$this->drive) {
            $this->initGdrive();
        }

        if (!$this->drive) return null;

        $name = gettype($file) === 'object' ? $file->getClientOriginalName() : $file;
        $googleServiceDriveDriveFile = new DriveFile([
            'name' => $name,
            'parents' => empty($parent_id) ? 'root' : [$parent_id],
        ]);
        
        if (gettype($file) === 'object') {
            $content = File::get($file->getRealPath());
            $mimeType = $file->getClientMimeType();
        } else {
            $content = Storage::get($file);
            $mimeType = Storage::mimeType($file);
        }

        return $this->drive->files->create($googleServiceDriveDriveFile, [
            'data' => $content,
            'mimeType' => $mimeType,
            'uploadType' => 'multipart',
            'fields' => 'id',
        ]);
    }

    public function storeFile($file, $parent_id = null)
    {
        if (!$this->drive) {
            $this->initGdrive();
        }

        if (!$this->drive) return null;

        $name = explode('/', (string) $file);
        $file_name = end($name);
        $googleServiceDriveDriveFile = new DriveFile([
            'name' => $file_name,
            'parents' => empty($parent_id) ? 'root' : [$parent_id],
        ]);

        return $this->drive->files->create($googleServiceDriveDriveFile, [
            'data' => file_get_contents($file),
            'mimeType' => 'application/octet-stream',
            'uploadType' => 'media',
            'fields' => 'id',
        ]);
    }
}