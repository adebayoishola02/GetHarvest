<?php

namespace App\Services;

use App\Models\HarvestAccounts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Log;

class HarvestAccountService
{
    public function getAll($user, array $filters = [])
    {
        $query = HarvestAccounts::where('company_uuid', $user->company_uuid);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('harvest_email', 'like', "%{$search}%")
                    ->orWhere('harvest_user_id', 'like', "%{$search}%");
            });
        }

        return $query->orderBy($filters['order_by'] ?? 'created_at', $filters['sort'] ?? 'desc')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function findByUuid($user, string $uuid)
    {
        return HarvestAccounts::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function create(array $data, $user): HarvestAccounts
    {
        return DB::transaction(function () use ($data, $user) {

            // Exchange authorization code
            $response = Http::asForm()->post('https://id.getharvest.com/api/v2/oauth2/token', [
                'code'          => $data['authorization_code'],
                'grant_type'    => 'authorization_code',
                'redirect_uri'  => env('HARVEST_REDIRECT_URI'),
                'client_id'     => env('HARVEST_CLIENT_ID'),
                'client_secret' => env('HARVEST_CLIENT_SECRET'),
            ]);

            if ($response->failed()) {
                throw new Exception('Harvest Token Exchange Failed: ' . $response->body());
            }

            $tokenData = $response->json();
            $accessToken = $tokenData['access_token'];

            // 2. Get available accounts (this works without Harvest-Account-Id)
            $accountsResponse = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
                'User-Agent'    => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->get('https://id.getharvest.com/api/v2/accounts');

            if ($accountsResponse->failed()) {
                throw new Exception('Failed to fetch Harvest accounts: ' . $accountsResponse->body());
            }

            $accountsData = $accountsResponse->json();

            if (empty($accountsData['accounts'][0]['id'])) {
                throw new Exception('No Harvest account found for this user.');
            }

            // Take the first Harvest account (you can modify if user has multiple)
            $harvestAccount = collect($accountsData['accounts'])
                ->where('product', 'harvest')
                ->first() ?? $accountsData['accounts'][0];

            $accountId = $harvestAccount['id'];

            // 3. Now fetch user info with the correct Account ID
            $userResponse = Http::withHeaders([
                'Authorization'    => 'Bearer ' . $accessToken,
                'Harvest-Account-Id' => $accountId,
                'User-Agent'       => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->get('https://api.harvestapp.com/v2/users/me');

            if ($userResponse->failed()) {
                throw new Exception('Failed to fetch user info: ' . $userResponse->body());
            }

            $harvestUser = $userResponse->json();

            $account = new HarvestAccounts();
            $account->company_uuid     = $user->company_uuid;
            $account->created_by_uuid  = $user->uuid;
            $account->harvest_user_id  = $harvestUser['id'];
            $account->harvest_email    = $harvestUser['email'] ?? null;
            $account->harvest_account_id = $accountId ?? null; // if returned
            $account->access_token     = $tokenData['access_token'];
            $account->refresh_token    = $tokenData['refresh_token'] ?? null;
            $account->token_expires_at = Carbon::now()->addSeconds($tokenData['expires_in'] ?? 64800); // ~18 hours
            $account->is_active        = $data['is_active'] ?? true;

            $account->save();

            return $account;
        });
    }

    public function update(array $data, HarvestAccounts $account): HarvestAccounts
    {
        return DB::transaction(function () use ($data, $account) {

            // 1. Exchange authorization code for new tokens
            $tokenResponse = Http::asForm()->post('https://id.getharvest.com/api/v2/oauth2/token', [
                'code'          => $data['authorization_code'],
                'grant_type'    => 'authorization_code',
                'redirect_uri'  => env('HARVEST_REDIRECT_URI'),
                'client_id'     => env('HARVEST_CLIENT_ID'),
                'client_secret' => env('HARVEST_CLIENT_SECRET'),
            ]);

            if ($tokenResponse->failed()) {
                throw new Exception('Harvest Token Exchange Failed: ' . $tokenResponse->body());
            }

            $tokenData = $tokenResponse->json();
            $accessToken = $tokenData['access_token'];

            // 2. Get Harvest Account ID (required)
            $accountsResponse = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
                'User-Agent'    => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->get('https://id.getharvest.com/api/v2/accounts');

            if ($accountsResponse->failed()) {
                throw new Exception('Failed to fetch Harvest accounts: ' . $accountsResponse->body());
            }

            $accountsData = $accountsResponse->json();

            if (empty($accountsData['accounts'][0]['id'])) {
                throw new Exception('No Harvest account found.');
            }

            // Get the first Harvest account
            $harvestAccountData = collect($accountsData['accounts'])
                ->where('product', 'harvest')
                ->first() ?? $accountsData['accounts'][0];

            $harvestAccountId = $harvestAccountData['id'];

            // 3. Fetch user info with correct headers
            $userResponse = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $accessToken,
                'Harvest-Account-Id' => $harvestAccountId,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->get('https://api.harvestapp.com/v2/users/me');

            if ($userResponse->failed()) {
                throw new Exception('Failed to fetch Harvest user info: ' . $userResponse->body());
            }

            $harvestUser = $userResponse->json();

            // 4. Update the account
            $account->harvest_user_id    = $harvestUser['id'];
            $account->harvest_email      = $harvestUser['email'] ?? $account->harvest_email;
            $account->harvest_account_id = $harvestAccountId;
            $account->access_token       = $accessToken;
            $account->refresh_token      = $tokenData['refresh_token'] ?? $account->refresh_token;
            $account->token_expires_at   = Carbon::now()->addSeconds($tokenData['expires_in'] ?? 64800);
            $account->is_active          = $data['is_active'] ?? $account->is_active;

            $account->save();

            return $account->fresh();
        });
    }

    public function delete(HarvestAccounts $account): bool
    {
        return DB::transaction(function () use ($account) {

            // Delete All Related Data (Nuclear Option)
            $this->handleRelatedDataOnDisconnect($account);

            // Delete All Related Data (keep records)
            // $this->handleRelatedDataOnDisconnectSoft($account); 

            return $account->forceDelete(); // or ->delete() if using soft deletes
        });
    }

    private function handleRelatedDataOnDisconnectSoft(HarvestAccounts $account)
    {
        // DropBoxFiles::where('account_uuid', $account->uuid)->update(['account_uuid' => null]);
        // DropBoxFolder::where('account_uuid', $account->uuid)->update(['account_uuid' => null]);

        // Log::info("Harvest Account disconnected. Data preserved.", [
        //     'account_uuid' => $account->uuid
        // ]);
    }

    private function handleRelatedDataOnDisconnect(HarvestAccounts $account)
    {
        // DropBoxFiles::where('account_uuid', $account->uuid)->delete();
        // DropBoxFolder::where('account_uuid', $account->uuid)->delete();

        // Log::info("Harvest Account + all related data deleted.", [
        //     'account_uuid' => $account->uuid
        // ]);
    }
}
