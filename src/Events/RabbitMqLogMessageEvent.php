<?php namespace Matth\EventStack\Bridge\WebSocketBroadcast\Events;

use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class RabbitMqLogMessageEvent implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public string $timestamp;
    public string $hostname;

    public string $job_guid;
    public        $payload;
    public array  $headers;

    public function __construct(array $headers, $payload)
    {
        $this->payload   = $payload;
        $this->headers   = $headers;
        $this->job_guid  = "";
        $this->timestamp = $this->headers["timestamp_str"];
        $this->hostname  = $this->headers["hostname"];
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('dashboard')];
    }

    public function broadcastAs()
    {
        return "RabbitMqLogMessageEvent";
    }

    public function broadcastWith(): array
    {
        return [
            "hostname" => $this->hostname,
            "payload"  => $this->payload,
            "headers"  => $this->headers,
            "job_guid" => $this->job_guid,
        ];
    }
}
