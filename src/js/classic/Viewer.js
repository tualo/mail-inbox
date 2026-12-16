Ext.define('Tualo.MailInbox.classic.Viewer', {
    extend: 'Ext.panel.Panel',
    alias: 'widget.tualo_mail_inbox_viewer',
    requires: [
        'Tualo.MailInbox.classic.models.Viewer',
        'Tualo.MailInbox.classic.controller.Viewer'
    ],
    controller: 'tualo_mail_inbox_viewer',
    viewModel: {
        type: 'tualo_mail_inbox_viewer'
    },

    config: {
        messageId: null,
    },

    applyMessageId: function (messageId) {
        console.log('Applying messageId:', messageId);
        this.getViewModel().set('messageId', messageId);
        this.getViewController().readMessage(messageId);
    },

    loadRecord: function (record) {
        if (!record) return;
        this.getViewModel().set('record', record);
        this.getViewModel().set('messageId', record.get('message_id'));
        this.getViewController().readMessage(record.get('message_id'));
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
