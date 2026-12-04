const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const source = fs.readFileSync('public/assets/public-agent-tools.js', 'utf8');
(async () => {
  for (const mode of ['modern', 'legacy', 'unsupported']) {
    let tool;
    const context = {registerTool(value) { tool = value; }};
    const document = {getElementById() { return {textContent: JSON.stringify({name: 'ZemTab', telephone: '+251974217074'})}; }};
    const navigator = {};
    if (mode === 'modern') document.modelContext = context;
    if (mode === 'legacy') navigator.modelContext = context;
    vm.runInNewContext(source, {document, navigator});
    if (mode === 'unsupported') { assert.equal(tool, undefined); continue; }
    assert.equal(tool.name, 'get_zemtab_information');
    assert.equal(tool.annotations.readOnlyHint, true);
    assert.equal(JSON.parse((await tool.execute()).content[0].text).name, 'ZemTab');
  }
  console.log('Passed WebMCP registration checks for modern, legacy and unsupported browsers.');
})().catch(error => { console.error(error); process.exitCode = 1; });
