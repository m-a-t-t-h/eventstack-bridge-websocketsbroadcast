<?php namespace Matth\EventStack\Bridge\WebSocketBroadcast;

use Illuminate\Support\ServiceProvider;
use Matth\EventStack\Common\Services\UsesRabbitMq;
use Matth\EventStack\Bridge\WebSocketBroadcast\Commands\ListenBridgeBroadcastToWebsockets;

/**
 * The WebSocketBroadcast package listens for messages on a stream and broadcasts them via websockets
 */
class WebSocketBroadcastProvider extends ServiceProvider
{
    use UsesRabbitMq;

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                ListenBridgeBroadcastToWebsockets::class
            ]);
        }
    }
}
