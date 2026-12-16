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
            viewModel.set('message', message);
        }
    }
});