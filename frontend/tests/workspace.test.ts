import assert from 'node:assert/strict'
import test from 'node:test'
import { resolveWorkspacePersona } from '../src/utils/workspace.ts'

test('workspace persona follows the primary assigned role', () => {
  assert.equal(resolveWorkspacePersona(['Pharmacist']), 'pharmacist')
  assert.equal(resolveWorkspacePersona(['Storekeeper']), 'storekeeper')
  assert.equal(resolveWorkspacePersona(['Administrator']), 'administrator')
  assert.equal(resolveWorkspacePersona([]), 'staff')
  assert.equal(resolveWorkspacePersona(['Auditor']), 'staff')
})

test('administrator takes precedence when multiple roles are assigned', () => {
  assert.equal(resolveWorkspacePersona(['Pharmacist', 'Administrator']), 'administrator')
  assert.equal(resolveWorkspacePersona(['Storekeeper', 'Pharmacist']), 'pharmacist')
})
