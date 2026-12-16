Ext.define('Tualo.MailInbox.classic.models.Viewer', {
    extend: 'Ext.app.ViewModel',
    alias: 'viewmodel.tualo_mail_inbox_viewer',
    data: {
        messageId: null,
        message: null
    },
    formulas: {
        messageStatusHidden: function (get) {
            var message = get('message');
            return message ? Ext.isEmpty(message.status) : true;
        }
    }
});