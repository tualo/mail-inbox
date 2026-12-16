Ext.define('Tualo.MailInbox.lazy.Viewer', {
    extend: 'Ext.panel.Panel',
    alias: 'widget.tualo_mail_inbox_viewer',

    config: {
        messageId: null,
    },

    applyMessageId: function (messageId) {
        this.getViewModel().set('messageId', messageId);
    },
    layout: 'form',
    anchor: '100%',
    items: [{
        fieldLabel: 'Absender',
        name: 'sender',
        xtype: 'textfield',
        allowBlank: false
    }, {
        fieldLabel: 'Empfänger',
        name: 'recipient',
        xtype: 'textfield',
        allowBlank: false
    }, {
        fieldLabel: 'Betreff',
        name: 'subject',
        xtype: 'textfield',
        allowBlank: false
    }, {
        fieldLabel: 'Nachricht',
        name: 'message',
        xtype: 'textarea',
        allowBlank: false
    }],
});
