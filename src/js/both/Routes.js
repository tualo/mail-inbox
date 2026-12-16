Ext.Loader.setPath('Tualo.MailInbox.lazy', './mail-inbox');

Ext.define('Tualo.routes.MailInbox', {
    statics: {
        load: async function () {
            return [
                {
                    name: 'mail-inbox(/:{id})',
                    path: '#mail-inbox(/:{id})'
                }
            ]
        }
    },
    url: 'mail-inbox(/:{id})',
    handler: {
        action: function (values) {
            Ext.getApplication().addView('Tualo.MailInbox.lazy.Viewer', {
                messageId: values.id
            });
        },
        before: async function (values, action) {
            try {
                action.resume();
                /*
                if (await Tualo.routes.MailInbox.canRead()) {
                    action.resume();
                    return;
                }
                Ext.Msg.alert('Bewerbungen', 'Keine Berechtigung für Bewerbungen.');
                */
            } catch (error) {
                Ext.Msg.alert('Mail-Inbox', Ext.String.htmlEncode(error.message));
            }
            action.stop();
        }
    }
});
