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
        },
        dateTime: function (get) {
            var message = get('message');
            if (!message || !message.headers || !message.headers.date) return '';
            var date = new Date(message.headers.date);
            return date.toLocaleString('de-DE');
        }
    }
});