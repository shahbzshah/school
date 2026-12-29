<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $this->repairClients();

        $this->recreateTable('oauth_auth_codes', ['id', 'user_id', 'client_id', 'scopes', 'revoked', 'expires_at'], function (Blueprint $table): void {
            $table->char('id', 80)->primary();
            $table->foreignId('user_id')->index();
            $table->foreignUuid('client_id');
            $table->text('scopes')->nullable();
            $table->boolean('revoked');
            $table->dateTime('expires_at')->nullable();
        });

        $this->recreateTable('oauth_access_tokens', ['id', 'user_id', 'client_id', 'name', 'scopes', 'revoked', 'expires_at'], function (Blueprint $table): void {
            $table->char('id', 80)->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->foreignUuid('client_id');
            $table->string('name')->nullable();
            $table->text('scopes')->nullable();
            $table->boolean('revoked');
            $table->timestamps();
            $table->dateTime('expires_at')->nullable();
        });

        $this->recreateTable('oauth_refresh_tokens', ['id', 'access_token_id', 'revoked', 'expires_at'], function (Blueprint $table): void {
            $table->char('id', 80)->primary();
            $table->char('access_token_id', 80)->index();
            $table->boolean('revoked');
            $table->dateTime('expires_at')->nullable();
        });

        $this->recreateTable('oauth_device_codes', ['id', 'user_id', 'client_id', 'user_code', 'scopes', 'revoked', 'expires_at'], function (Blueprint $table): void {
            $table->char('id', 80)->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->foreignUuid('client_id')->index();
            $table->char('user_code', 8)->unique();
            $table->text('scopes');
            $table->boolean('revoked');
            $table->dateTime('user_approved_at')->nullable();
            $table->dateTime('last_polled_at')->nullable();
            $table->dateTime('expires_at')->nullable();
        });

        $this->seedPersonalAccessClient();
    }

    public function down(): void
    {
        //
    }

    private function repairClients(): void
    {
        if (! Schema::hasTable('oauth_clients')) {
            $this->createClientsTable();

            return;
        }

        $isV13 = Schema::hasColumn('oauth_clients', 'grant_types')
            && Schema::hasColumn('oauth_clients', 'redirect_uris')
            && Schema::hasColumn('oauth_clients', 'owner_type')
            && Schema::hasColumn('oauth_clients', 'owner_id');

        if ($isV13) {
            return;
        }

        $legacy = DB::table('oauth_clients')->get();

        Schema::dropIfExists('oauth_clients_v13');
        $this->createClientsTable('oauth_clients_v13');

        foreach ($legacy as $client) {
            $this->copyLegacyClient((array) $client);
        }

        Schema::drop('oauth_clients');
        Schema::rename('oauth_clients_v13', 'oauth_clients');
    }

    private function createClientsTable(string $name = 'oauth_clients'): void
    {
        Schema::create($name, function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->nullableMorphs('owner');
            $table->string('name');
            $table->string('secret')->nullable();
            $table->string('provider')->nullable();
            $table->text('redirect_uris');
            $table->text('grant_types');
            $table->boolean('revoked');
            $table->timestamps();
        });
    }

    private function copyLegacyClient(array $client): void
    {
        $grants = [];

        if (! empty($client['grant_types'])) {
            $decoded = json_decode((string) $client['grant_types'], true);
            $grants = is_array($decoded) ? $decoded : [];
        }

        if (empty($grants) && ! empty($client['personal_access_client'])) {
            $grants[] = 'personal_access';
        }

        if (empty($grants) && ! empty($client['password_client'])) {
            $grants = array_merge($grants, ['password', 'refresh_token']);
        }

        if (empty($grants)) {
            $grants = ['personal_access'];
        }

        $redirect = $client['redirect_uris'] ?? $client['redirect'] ?? null;

        if (is_string($redirect)) {
            $decoded = json_decode($redirect, true);
            $redirects = is_array($decoded) ? $decoded : [$redirect];
        } elseif (is_array($redirect)) {
            $redirects = $redirect;
        } else {
            $redirects = [];
        }

        $id = trim((string) ($client['id'] ?? ''));
        $secret = $client['secret'] ?? null;

        if (is_string($secret) && $secret !== '' && ! preg_match('/^\$2[aby]\$/', $secret)) {
            $secret = Hash::make($secret);
        }

        DB::table('oauth_clients_v13')->insert([
            'id' => $id !== '' ? $id : (string) Str::uuid(),
            'owner_type' => null,
            'owner_id' => null,
            'name' => $client['name'] ?? 'Client',
            'secret' => $secret,
            'provider' => $client['provider'] ?? null,
            'redirect_uris' => json_encode(array_values(array_filter($redirects))),
            'grant_types' => json_encode(array_values(array_unique($grants))),
            'revoked' => (bool) ($client['revoked'] ?? false),
            'created_at' => $client['created_at'] ?? now(),
            'updated_at' => $client['updated_at'] ?? now(),
        ]);
    }

    private function recreateTable(string $table, array $requiredColumns, Closure $definition): void
    {
        if ($this->tableIsCurrent($table, $requiredColumns)) {
            return;
        }

        Schema::dropIfExists($table);

        Schema::create($table, $definition);
    }

    private function tableIsCurrent(string $table, array $requiredColumns): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        foreach ($requiredColumns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return false;
            }
        }

        if (! Schema::hasColumn($table, 'client_id')) {
            return true;
        }

        foreach (Schema::getColumns($table) as $column) {
            if (($column['name'] ?? null) !== 'client_id') {
                continue;
            }

            $type = strtolower((string) ($column['type_name'] ?? $column['type'] ?? ''));

            return in_array($type, ['char', 'varchar', 'string', 'uuid'], true);
        }

        return false;
    }

    private function seedPersonalAccessClient(): void
    {
        if (! Schema::hasTable('oauth_clients')) {
            return;
        }

        $exists = DB::table('oauth_clients')
            ->where('revoked', false)
            ->get(['grant_types'])
            ->contains(function ($client): bool {
                $grants = json_decode((string) $client->grant_types, true);

                return is_array($grants) && in_array('personal_access', $grants, true);
            });

        if ($exists) {
            return;
        }

        DB::table('oauth_clients')->insert([
            'id' => (string) Str::uuid(),
            'owner_type' => null,
            'owner_id' => null,
            'name' => 'Laravel Personal Access Client',
            'secret' => null,
            'provider' => null,
            'redirect_uris' => json_encode([url('/')]),
            'grant_types' => json_encode(['personal_access']),
            'revoked' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
