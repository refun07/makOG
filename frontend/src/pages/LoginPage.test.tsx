import React from 'react'
import { render, screen } from '@testing-library/react'
import { BrowserRouter } from 'react-router-dom'
import { describe, expect, it } from 'vitest'
import { AuthProvider } from '../context/AuthContext'
import { LoginPage } from './LoginPage'

describe('LoginPage', () => {
  it('renders sign in button', () => {
    render(
      <AuthProvider>
        <BrowserRouter>
          <LoginPage />
        </BrowserRouter>
      </AuthProvider>,
    )

    expect(screen.getByRole('button', { name: /sign in/i })).toBeInTheDocument()
  })
})
