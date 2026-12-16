Ext.define('Tualo.MailInbox.classic.controller.Viewer', {
    extend: 'Ext.app.ViewController',
    alias: 'controller.tualo_mail_inbox_viewer',
    mixins: [
    ],
    onBoxReady: function () {
        var view = this.getView();
        var messageId = view.getMessageId();
        if (messageId) {
            // Load the message data using the messageId
            this.readMessage(messageId);
        }
    },
    processMessage: function (message) {
        let view = this.getView(),
            viewModel = view.getViewModel(),
            attachments = message.content?.attachments,
            deliveryStatus = Array.isArray(attachments) && attachments.find(attachment =>
                attachment?.mediaType?.toLowerCase() === 'message/delivery-status' &&
                typeof attachment.content === 'string'
            );
        if (deliveryStatus) {
            message.status = deliveryStatus.content;
        }
        viewModel.set('message', message);
    },
    readMessage: async function (messageId) {
        let view = this.getView(),
            viewModel = view.getViewModel(),
            messageID = viewModel.get('messageId'),
            message = null
            ;
        if (messageID) {
            // Load the message data using the messageID
            message = await fetch('./mail-inbox/message/' + encodeURIComponent(messageID));
            message = await message.json();
            this.processMessage(message);
        }
    }
});