<?php namespace Matth\EventStack\Bridge\WebSocketBroadcast;

use Illuminate\Support\ServiceProvider;
use Matth\EventStack\Services\Common\UsesRabbitMq;


/**
 * The WebSocketBroadcast package listens for messages on a stream and broadcasts them via websockets
 */
class WebSocketBroadcastProvider extends ServiceProvider
{
    use UsesRabbitMq;

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/config.php', 'eventstack-bridge-websocketbroadcast');
    }

    public function boot(): void
    {
        $this->publishes([__DIR__ . '/../config/config.php' => config_path('eventstack-bridge-websocketbroadcast.php')], 'eventstack-bridge-websocketbroadcast');

        if ($this->app->runningInConsole()) {
            $this->commands([]);
        }
    }
}
