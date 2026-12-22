<?php namespace Matth\EventStack\Bridge\WebSocketBroadcast\Events;

class RabbitMqLogMessageEvent extends WebsocketMessage
{
    public string $job_guid;
    public        $payload;
    public array  $headers;

    public function __construct(string $content_type, $payload, array $headers)
    {
        \Log::debug(__METHOD__);
        $this->payload   = $payload;
        $this->headers   = $headers;
        $this->job_guid  = "";
        $this->timestamp = $this->headers["timestamp_str"];
        $this->hostname  = $this->headers["hostname"];
    }

    public function broadcastAs()
    {
        return "RabbitMqLogMessageEvent";
    }

    public function broadcastWith(): array
    {
        return [
            "text"     => $this->payload,
            "hostname" => $this->hostname,
            "job_guid" => $this->job_guid,
            "payload"  => $this->payload,
            "headers"  => $this->headers,
        ];
    }
}
