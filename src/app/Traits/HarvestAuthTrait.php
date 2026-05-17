<?php

namespace App\Traits;

use App\Models\HarvestAccounts;
use App\Models\HarvestClients;
use App\Models\HarvestInvoice;
use App\Models\HarvestProject;
use App\Models\HarvestTasks;
use Illuminate\Support\Facades\Http;
use Exception;
use Carbon\Carbon;

trait HarvestAuthTrait
{
    /**
     * Get the connected Harvest OAuth account
     */
    private function getAccount(string $accountUuid, $user)
    {
        return HarvestAccounts::where('uuid', $accountUuid)
            ->where('company_uuid', $user->company_uuid)
            ->where('is_active', true)
            ->firstOrFail();
    }

    private function getClient(string $clientUuid, $user)
    {
        return HarvestClients::where('uuid', $clientUuid)
            ->where('company_uuid', $user->company_uuid)
            ->firstOrFail();
    }

    private function getProject(string $projectUuid, $user)
    {
        return HarvestProject::where('uuid', $projectUuid)
            ->where('company_uuid', $user->company_uuid)
            ->firstOrFail();
    }

    private function getTask(string $taskUuid, $user)
    {
        return HarvestTasks::where('uuid', $taskUuid)
            ->where('company_uuid', $user->company_uuid)
            ->firstOrFail();
    }

    private function getInvoice(string $InvoiceUuid, $user)
    {
        return HarvestInvoice::where('uuid', $InvoiceUuid)
            ->where('company_uuid', $user->company_uuid)
            ->firstOrFail();
    }

    /**
     * Get valid OAuth2 Access Token (with automatic refresh)
     */
    protected function getHarvestAccessToken($account): string
    {
        // Check if token is expired or about to expire
        if ($this->isTokenExpired($account)) {
            $account = $this->refreshHarvestToken($account);
        }

        return $account->access_token;
    }

    /**
     * Check if token needs refreshing
     */
    protected function isTokenExpired($account): bool
    {
        if (empty($account->expires_at)) {
            return true;
        }

        // Refresh 5 minutes before expiry
        return Carbon::parse($account->expires_at)->subMinutes(5)->isPast();
    }

    /**
     * Refresh OAuth2 Token from Harvest
     */
    protected function refreshHarvestToken($account)
    {
        if (empty($account->refresh_token)) {
            throw new Exception('Refresh token is missing. Please re-authenticate your Harvest account.');
        }

        $response = Http::asForm()->post('https://id.getharvest.com/api/v2/oauth2/token', [
            'client_id'     => env('HARVEST_CLIENT_ID'),
            'client_secret' => env('HARVEST_CLIENT_SECRET'),
            'refresh_token' => $account->refresh_token,
            'grant_type'    => 'refresh_token',
        ]);

        if ($response->failed()) {
            throw new Exception('Failed to refresh Harvest token: ' . $response->body());
        }

        $data = $response->json();

        // Update the account with new tokens
        $account->update([
            'access_token'  => $data['access_token'],
            'refresh_token' => $data['refresh_token'] ?? $account->refresh_token,
            'expires_at'    => Carbon::now()->addSeconds($data['expires_in']),
        ]);

        return $account->fresh();
    }

    /**
     * Optional: Revoke token (for logout/disconnect)
     */
    public function revokeHarvestToken($account): void
    {
        // Harvest doesn't have a direct revoke endpoint for OAuth2 like Google,
        // but you can just delete the local tokens
        $account->update([
            'access_token'  => null,
            'refresh_token' => null,
            'expires_at'    => null,
        ]);
    }
}
