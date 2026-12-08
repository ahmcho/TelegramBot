<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Enums;

/**
 * Telegram Bot API Methods Enumeration
 *
 * Defines all supported Telegram Bot API methods as type-safe enum values.
 * Uses backing store for method names to ensure correctness in API calls.
 */
enum ApiMethod: string
{
    // Updates
    case GetUpdates = 'getUpdates';

        // Message methods
    case SendMessage = 'sendMessage';
    case EditMessageText = 'editMessageText';
    case EditMessageCaption = 'editMessageCaption';
    case DeleteMessage = 'deleteMessage';
    case ForwardMessage = 'forwardMessage';
    case CopyMessage = 'copyMessage';

        // File operations
    case GetFile = 'getFile';

        // Media methods
    case SendMediaGroup = 'sendMediaGroup';
    case SendPhoto = 'sendPhoto';
    case SendDocument = 'sendDocument';
    case SendVideo = 'sendVideo';
    case SendAudio = 'sendAudio';
    case SendVoice = 'sendVoice';
    case SendAnimation = 'sendAnimation';
    case SendSticker = 'sendSticker';
    case SendLocation = 'sendLocation';
    case SendVenue = 'sendVenue';
    case SendContact = 'sendContact';
    case SendPoll = 'sendPoll';
    case StopPoll = 'stopPoll';
    case ClosePoll = 'closePoll';
    case SendDice = 'sendDice';
    case GetCustomEmojiStickers = 'getCustomEmojiStickers';

        // Chat actions
    case SendChatAction = 'sendChatAction';

        // Bot info
    case GetMe = 'getMe';

        // Chat operations
    case GetChat = 'getChat';
    case GetChatMember = 'getChatMember';
    case GetChatAdministrators = 'getChatAdministrators';
    case GetChatMemberCount = 'getChatMemberCount';
    case BanChatMember = 'banChatMember';
    case UnbanChatMember = 'unbanChatMember';
    case RestrictChatMember = 'restrictChatMember';
    case PromoteChatMember = 'promoteChatMember';
    case LeaveChat = 'leaveChat';

        // Message management
    case PinChatMessage = 'pinChatMessage';
    case UnpinChatMessage = 'unpinChatMessage';
    case UnpinAllChatMessages = 'unpinAllChatMessages';

        // Chat settings
    case SetChatTitle = 'setChatTitle';
    case SetChatDescription = 'setChatDescription';
    case SetChatPhoto = 'setChatPhoto';
    case DeleteChatPhoto = 'deleteChatPhoto';
    case SetChatPermissions = 'setChatPermissions';
    case GetChatMenuButton = 'getChatMenuButton';
    case SetChatMenuButton = 'setChatMenuButton';

        // Invite links
    case CreateChatInviteLink = 'createChatInviteLink';
    case EditChatInviteLink = 'editChatInviteLink';
    case RevokeChatInviteLink = 'revokeChatInviteLink';
    case ExportChatInviteLink = 'exportChatInviteLink';
    case GetChatInviteLink = 'getChatInviteLink';
    case GetChatInviteLinkCounts = 'getChatInviteLinkCounts';
    case GetChatInviteLinkMembers = 'getChatInviteLinkMembers';
    case EditChatSubscriptionInviteLink = 'editChatSubscriptionInviteLink';

        // Forum topics
    case CreateForumTopic = 'createForumTopic';
    case EditForumTopic = 'editForumTopic';
    case CloseForumTopic = 'closeForumTopic';
    case ReopenForumTopic = 'reopenForumTopic';
    case DeleteForumTopic = 'deleteForumTopic';
    case UnpinAllForumTopicMessages = 'unpinAllForumTopicMessages';
    case EditGeneralForumTopic = 'editGeneralForumTopic';
    case CloseGeneralForumTopic = 'closeGeneralForumTopic';
    case ReopenGeneralForumTopic = 'reopenGeneralForumTopic';
    case HideGeneralForumTopic = 'hideGeneralForumTopic';
    case UnhideGeneralForumTopic = 'unhideGeneralForumTopic';
    case GetForumTopic = 'getForumTopic';
    case GetForumTopics = 'getForumTopics';
    case GetForumTopicIconStickers = 'getForumTopicIconStickers';

        // Webhook management
    case SetWebhook = 'setWebhook';
    case GetWebhookInfo = 'getWebhookInfo';
    case DeleteWebhook = 'deleteWebhook';

        // Callback queries
    case AnswerCallbackQuery = 'answerCallbackQuery';
    case AnswerInlineQuery = 'answerInlineQuery';

        // Games
    case SendGame = 'sendGame';
    case SetGameScore = 'setGameScore';
    case GetGameHighScores = 'getGameHighScores';

        // Payments
    case SendInvoice = 'sendInvoice';
    case AnswerPreCheckoutQuery = 'answerPreCheckoutQuery';

    /**
     * Check if this method supports bulk operations
     */
    public function isBulkCapable(): bool
    {
        return in_array($this, [
            self::SendMessage, self::SendPhoto, self::SendDocument, self::SendVideo,
            self::SendAudio, self::SendVoice, self::SendAnimation, self::CopyMessage,
        ], true);
    }

    /**
     * Get required parameters for this method
     * @return array<string>
     */
    public function requiredParams(): array
    {
        return match ($this) {
            self::SendMessage => ['chat_id', 'text'],
            self::SendPhoto => ['chat_id', 'photo'],
            self::SendDocument => ['chat_id', 'document'],
            self::SendVideo => ['chat_id', 'video'],
            self::SendAudio => ['chat_id', 'audio'],
            self::SendVoice => ['chat_id', 'voice'],
            self::SendAnimation => ['chat_id', 'animation'],
            self::SendSticker => ['chat_id', 'sticker'],
            self::CopyMessage => ['chat_id', 'from_chat_id', 'message_id'],
            self::EditMessageText => ['chat_id', 'message_id', 'text'],
            self::EditMessageCaption => ['chat_id', 'message_id'],
            self::DeleteMessage => ['chat_id', 'message_id'],
            self::ForwardMessage => ['chat_id', 'from_chat_id', 'message_id'],
            default => ['chat_id'],
        };
    }

    /**
     * Check if this method supports media uploads
     */
    public function supportsMedia(): bool
    {
        return str_starts_with($this->value, 'send') &&
               in_array(substr($this->value, 4), [
                   'Photo', 'Video', 'Audio', 'Document', 'Animation', 'Voice', 'Sticker'
               ], true);
    }
}
