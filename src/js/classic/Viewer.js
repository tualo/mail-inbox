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
        this.getController().readMessage(messageId);
    },

    loadRecord: function (record) {
        if (!record) return;
        this.getViewModel().set('record', record);
        this.getViewModel().set('messageId', record.get('message_id'));
        this.getController().readMessage(record.get('message_id'));
    },

    layout: 'form',
    anchor: '100%',
    scrollable: 'y',
    tbar: [
        '->', {
            xtype: 'glyphtool',
            glyphPrefix: 'fa fa-',
            glyph: 'square-check',
            tooltip: 'Nachricht als bearbeitet markieren',
            handler: function (event, toolEl, panel) {
                // panel.up('window')?.close();
                panel.getController().markAsDone();
            }
        }],
    items: [{
        fieldLabel: 'Absender',
        name: 'sender',
        xtype: 'displayfield',
        bind: '{message.headers.from.email}',
    }, {
        fieldLabel: 'Empfänger',
        name: 'recipient',
        xtype: 'displayfield',
        bind: '{message.headers.to.email}',
    }, {
        fieldLabel: 'Betreff',
        name: 'subject',
        xtype: 'displayfield',
        bind: '{message.headers.subject}',
    }, {
        fieldLabel: 'Datum',
        name: 'date',
        xtype: 'displayfield',
        bind: {
            value: '{dateTime}'
        },
    }, {
        fieldLabel: 'Status',
        name: 'status',
        xtype: 'displayfield',
        htmlEncode: true,
        fieldStyle: 'white-space: pre-wrap;',
        bind: {
            value: '{message.status}',
            hidden: '{messageStatusHidden}'
        }
    }, {
        fieldLabel: 'Nachricht',
        name: 'message',
        // pre style for preserving line breaks
        fieldStyle: 'white-space: pre-wrap;',
        xtype: 'displayfield',
        bind: '{message.content.text}',
    }],
});
