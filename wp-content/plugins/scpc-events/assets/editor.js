(() => {
  const { TextControl } = wp.components;
  const { useDispatch, useSelect } = wp.data;
  const { PluginDocumentSettingPanel } = wp.editor;
  const { createElement: element } = wp.element;

  const { fields } = window.scpcEventEditor;

  function EventSettings() {
    const meta = useSelect((select) => select('core/editor').getEditedPostAttribute('meta'), []);
    const { editPost } = useDispatch('core/editor');

    return element(
      PluginDocumentSettingPanel,
      { name: 'event-details', title: 'تفاصيل الفعالية' },
      fields.map(({ key, label, type }) =>
        element(TextControl, {
          key,
          label,
          type,
          value: meta?.[key] || '',
          min: type === 'number' ? 0 : undefined,
          onChange: (value) => {
            const fieldValue = type === 'number' ? Number.parseInt(value, 10) || 0 : value;
            editPost({ meta: { ...meta, [key]: fieldValue } });
          },
        }),
      ),
    );
  }

  wp.plugins.registerPlugin('scpc-events', { render: EventSettings });
})();
