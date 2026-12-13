document.addEventListener('DOMContentLoaded', () => {
    const appConfig = (() => {
        const el = document.getElementById('app-config')
        return el ? JSON.parse(el.textContent) : {}
    })()

    // =========================================================================
    // EDIT MODE TOGGLE
    // =========================================================================

    const editBtn    = document.getElementById('profile-edit-btn')
    const cancelBtn  = document.getElementById('profile-cancel-btn')
    const profileView = document.getElementById('profile-view')
    const editForm   = document.getElementById('profile-edit-form')

    editBtn.addEventListener('click', () => {
        profileView.hidden = true
        editForm.hidden = false
        const usernameInput = document.getElementById('username-input')
        usernameInput.focus()
        const length = usernameInput.value.length
        usernameInput.setSelectionRange(length, length)
    })

    cancelBtn?.addEventListener('click', () => {
        profileView.hidden = false
        editForm.hidden = true
        resetUsernameStatus()
    })

    // =========================================================================
    // AVATAR SELECTION
    // =========================================================================

    const avatarOptions = document.querySelectorAll('.avatar-option input[type="radio"]')
    const avatarPreview = document.getElementById('profile-avatar-img')

    avatarOptions.forEach(radio => {
        radio.addEventListener('change', () => {
            const img = radio.closest('.avatar-option')?.querySelector('.avatar-option-img')
            if (img && avatarPreview) {
                avatarPreview.src = img.src
            }
            document.querySelectorAll('.avatar-option').forEach(opt => opt.classList.remove('selected'))
            radio.closest('.avatar-option')?.classList.add('selected')
        })
    })

    // =========================================================================
    // FRANCHISE STATS DROPDOWN
    // =========================================================================

    const franchiseSelect = document.getElementById('franchise-select')
    const panels = document.querySelectorAll('.franchise-stats-panel')

    franchiseSelect?.addEventListener('change', () => {
        const selectedId = franchiseSelect.value

        panels.forEach(panel => {
            panel.hidden = panel.id !== `stats-franchise-${selectedId}`
        })
    })


    // =========================================================================
    // USERNAME AVAILABILITY AJAX CHECK
    // =========================================================================

    const usernameInput = document.getElementById('username-input')
    const usernameStatus = document.getElementById('username-status')
    let usernameTimer = null
    let usernameController = null

    function setUsernameStatus(state, text = '') {
        usernameStatus.className = `username-status ${state}`.trim()
        usernameStatus.textContent = text
    }

    function resetUsernameStatus() {
        clearTimeout(usernameTimer)
        usernameController?.abort()
        setUsernameStatus('')
    }

    usernameInput?.addEventListener('input', () => {
        resetUsernameStatus()

        const value = usernameInput.value.trim()

        if(value === usernameInput.dataset.current) {
            return
        }

        setUsernameStatus('checking', 'Checking...')
        usernameTimer = setTimeout(() => checkUsername(value), 400)
    })

    async function checkUsername(value) {
        usernameController = new AbortController()

        try {
            const url = `${appConfig.baseUrl}/api/check/username?username=${encodeURIComponent(value)}`
            const response = await fetch(url, { signal: usernameController.signal })

            if(!response.ok) {
                throw new Error('Request failed')
            }

            const data = await response.json()

            if(data.available) {
                setUsernameStatus('available', 'Username available')
            } else {
                setUsernameStatus('taken', data.message ?? 'Username already taken')
            }
        } catch(e) {
            if(e.name !== 'AbortError') {
                setUsernameStatus('')
            }
        }
    }
})