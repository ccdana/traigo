<?php

namespace App\Services\Auth;

use App\Support\RecordIds;
use Illuminate\Auth\EloquentUserProvider;

final class StaffAndCustomerUserProvider extends EloquentUserProvider
{
    public function retrieveById($identifier)
    {
        $id = RecordIds::resolve('users', $identifier);

        return $id === null ? null : parent::retrieveById($id);
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token)
    {
        $id = RecordIds::resolve('users', $identifier);

        return $id === null ? null : parent::retrieveByToken($id, $token);
    }
}
