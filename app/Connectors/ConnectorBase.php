<?php

namespace App\Connectors;

use App\DTOs\DispatchResult;
use App\Models\Connector;
use App\Models\Event;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

abstract class ConnectorBase
{
    public function __construct(protected Connector $connector)
    {
    }

    abstract public function send(Event $event): DispatchResult;

    abstract public static function settingsRules(): array;

    protected function settings(): array
    {
        return $this->connector->connector_settings ?? [];
    }

    protected function http(): PendingRequest
    {
        return Http::timeout(10)->retry(2, 100, throw: false);
    }
}
