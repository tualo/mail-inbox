Ext.define('Tualo.MailInbox.lazy.controller.Viewer', {
    extend: 'Ext.app.ViewController',
    alias: 'controller.tualo_mail_inbox_viewer',
    mixins: [
    ],
    onBoxReady: function () {
        var view = this.getView();
        var messageId = view.getMessageId();
        if (messageId) {
            // Load the message data using the messageId
        }
    }
});