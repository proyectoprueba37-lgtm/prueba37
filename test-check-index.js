const fs = require('fs');
const { describe, it, expect } = require('vitest');

describe('project files', () => {
  it('has index.html', () => {
    expect(fs.existsSync('index.html')).toBe(true);
  });
});
