<?php

declare(strict_types=1);

namespace XipHub\XipSign\Sdk;

/**
 * The recipient an event tells of. An event of a recipient's turn, as recipient.signed is, carries
 * recipient_id in its data, which is read as the Envelope and so holds no such member.
 *
 * @internal
 */
trait EventRecipient
{
    private ?string $recipientId = null;

    /**
     * The id of the recipient whose turn the event tells of, one of its envelope's recipients, or
     * null where it tells of none, as an envelope's event does.
     */
    public function getRecipientId(): ?string
    {
        return $this->recipientId;
    }

    /**
     * Reads recipient_id from the event's data as the event is read. ObjectSerializer.php reads the
     * event through this.
     *
     * @internal
     */
    public function asAnswered(\stdClass $event): \stdClass
    {
        $recipient = $event->data->recipient_id ?? null;
        $this->recipientId = is_string($recipient) ? $recipient : null;

        return $event;
    }

    /**
     * Writes recipient_id back into the event's data, so that a print of the event and json_encode
     * leave it in. ObjectSerializer.php writes the event through this.
     *
     * @internal
     */
    public function asWritten(\stdClass $written): \stdClass
    {
        if ($this->recipientId !== null && isset($written->data)) {
            $written->data->recipient_id = $this->recipientId;
        }

        return $written;
    }
}
