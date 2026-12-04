(() => {
    const context = document.modelContext || navigator.modelContext;
    const data = document.getElementById('zemtab-public-information');
    if (!context?.registerTool || !data) return;
    try {
        const info = JSON.parse(data.textContent);
        Promise.resolve(context.registerTool({
            name: 'get_zemtab_information',
            description: 'Read public ZemTab features, provider and contact information. No customer records or write actions.',
            inputSchema: {type: 'object', properties: {}, additionalProperties: false},
            annotations: {readOnlyHint: true},
            execute: async () => ({content: [{type: 'text', text: JSON.stringify(info)}]})
        })).catch(() => {});
    } catch (_) { /* Unsupported browsers keep the normal homepage unchanged. */ }
})();
