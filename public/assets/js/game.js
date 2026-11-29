import { showAlert } from "./utils/alerts.js";

class Game {
    constructor(config) {
        this.initState(config)
        this.initDOMElements()
        this.initEvents()
        this.restoreGameState(config)
    }
        
    initState(config) {
        this.appConfig = this._parseAppConfig()

        this.slug = config.slug
        this.characters = config.characters
        this.guessedIds = new Set(config.guessedIds)
        this.isCompleted = config.isCompleted || false
        this.completedData = config.completedData || null

        this.isDropdownOpen = false
        this.isSubmitting = false
        this.currentFocus = -1
        this.previouslyFocused = null
        this.blurTimeout = null
    }

    initDOMElements() {
        // Search
        this.input = document.getElementById('character-search')
        this.clearBtn = document.getElementById('clear-character-search')
        this.dropdown = document.getElementById('autocomplete-results')
        this.status = document.getElementById('autocomplete-status')
        
        // Game actions
        this.tableBody = document.getElementById('guesses-body')
        this.surrenderBtn = document.getElementById('surrender-btn')

        // Game recap modal
        this.modal = document.getElementById('result-modal')
        this.modalTitle = document.getElementById('modal-title')
        this.modalImg = document.getElementById('modal-character-img')
        this.modalAttempts = document.getElementById('modal-attempts')
        this.modalStats = document.getElementById('modal-stats')
        this.modalGuest = document.getElementById('modal-guest')
        this.modalOverlay = document.querySelector('.modal-overlay')
        this.modalCloseBtn = document.querySelector('.modal-close')
        this.modalOpenBtn = document.getElementById('open-result-modal')

        // Game recap modal stats
        this.statPlayed = document.getElementById('stat-played')
        this.statCurrentStreak = document.getElementById('stat-current-streak')
        this.statMaxStreak = document.getElementById('stat-max-streak')
        this.statSurrenders = document.getElementById('stat-surrenders')
        this.statAvgAttempts = document.getElementById('stat-avg-attempts')
    }

    initEvents() {
        // Search input
        this.input.addEventListener('keydown', (e) => this.handleKeyboardNavigation(e))
        this.input.addEventListener('input', (e) => this.handleInput(e.target.value))
        this.input.addEventListener('blur', () => {
            this.blurTimeout = setTimeout(() => this.hideDropdown(), 150)
        })
        this.input.addEventListener('focus', () => {
            clearTimeout(this.blurTimeout)   
            if(this.input.value.trim()) this.handleInput(this.input.value)
        })
        this.input.addEventListener('click', () => {                                // Reopen suggestions on click when the list is closed but the input still has text
            if (!this.isDropdownOpen && this.input.value.trim()) {                  // Needed because 'focus' doesn't fire if the input never lost focus (e.g. after Escape)
                this.handleInput(this.input.value)
            }
        })
        this.dropdown.addEventListener('mousedown', (e) => e.preventDefault())      // Clicking a suggestion mustn't remove focus from input

        // Clear button
        this.clearBtn.addEventListener('mousedown', (e) => {
            e.preventDefault()
            this.clearInput()
        })

        // Surrender button
        this.surrenderBtn.addEventListener('click', () => this.surrender())

        // Modal
        this.modal.addEventListener('keydown', (e) => {
            if(e.key === 'Escape') this.closeModal()
        })
        this.modalOverlay.addEventListener('click', () => this.closeModal())
        this.modalOpenBtn.addEventListener('click', () => this.openModal(this.completedData))
        this.modalCloseBtn.addEventListener('click', () => this.closeModal())
    }

    restoreGameState(config) {
        // Repopulate table with existing guesses
        if (config.previousGuesses?.length > 0) {
            config.previousGuesses.forEach(guess => this.appendGuessRow(guess, true))
        }

        // Restore completed game state (UI)
        if(this.isCompleted) {
            this.input.disabled = true
            if(config.completedData) {
                this.openModal(config.completedData)
            }
        }

        this.enableSurrenderCheck()
    }


    // =========================================================================
    // SEARCH & AUTOCOMPLETE
    // =========================================================================

    handleInput(value) {
        this.currentFocus = -1

        const query = value.toLowerCase().trim()
        if(query.length < 1) {
            this.clearBtn.hidden = true
            this.hideDropdown()
            return
        }

        this.clearBtn.hidden = false

        const availableCharacters = this.characters.filter(char => !this.guessedIds.has(char.id))
        const matches = this._filterAndSortMatches(availableCharacters, query)

        this.renderDropdown(matches)
    }

    handleKeyboardNavigation(e) {
        if(!this.isDropdownOpen) return

        if(e.key === 'Escape') {
            this.hideDropdown()
            return
        }

        if(this.isSubmitting || this.isCompleted) {
            if(e.key === 'Enter') e.preventDefault()
            return
        }

        const items = this.dropdown.querySelectorAll('.autocomplete-item')
        if(items.length < 1) return

        if(e.key === 'ArrowDown') {
            e.preventDefault()
            this.currentFocus = (this.currentFocus + 1) % items.length
            this.setActiveItem(items)
        } else if(e.key === 'ArrowUp') {
            e.preventDefault()
            this.currentFocus = this.currentFocus <= 0 ? items.length - 1 : this.currentFocus - 1
            this.setActiveItem(items)
        } else if(e.key === 'Enter') {
            e.preventDefault()
            const itemToSelect = (this.currentFocus > -1 && items[this.currentFocus]) 
                ? items[this.currentFocus]
                : items[0]
            if(itemToSelect) itemToSelect.click()
        }
    }

    renderDropdown(list) {
        this.dropdown.innerHTML = ''
        this.input.removeAttribute('aria-activedescendant')

        if(list.length < 1) {
            this.hideDropdown()
            this.status.textContent = 'No results found'
            return
        }

        const baseUrl = this.appConfig?.baseUrl || ''
        const fragment = document.createDocumentFragment()

        list.forEach((char, index) => {
            const item = document.createElement('div')
            item.className = 'autocomplete-item'
            item.id = `autocomplete-item-${index}`
            item.setAttribute('role', 'option')
            item.setAttribute('aria-selected', 'false')

            const imgSrc = char.image_url 
                ? `${baseUrl}/assets/img/characters_icons/${this.slug}/${char.image_url}`
                : `${baseUrl}/assets/img/default-avatar.png`

            const img = document.createElement('img')
            img.className = 'autocomplete-img'
            img.src = imgSrc
            img.alt = char.name

            const name = document.createElement('span')
            name.className = 'autocomplete-name'
            name.textContent = char.name

            item.append(img, name)

            item.addEventListener('click', () => this.selectCharacter(char))
            fragment.appendChild(item)
        })
        
        this.dropdown.appendChild(fragment)
        this.isDropdownOpen = true
        this.dropdown.classList.add('is-open')
        this.dropdown.scrollTop = 0
        this.input.setAttribute('aria-expanded', 'true')
        this.status.textContent = list.length === 1
        ? '1 result available'
        : `${list.length} results available`
    }

    hideDropdown() {
        this.isDropdownOpen = false
        this.dropdown.classList.remove('is-open')
        this.dropdown.innerHTML = ''
        this.input.setAttribute('aria-expanded', 'false')
        this.input.removeAttribute('aria-activedescendant')
        this.status.textContent = ''
        this.currentFocus = -1
    }

    setActiveItem(items) {
        items.forEach(item => {
            item.classList.remove('active')
            item.setAttribute('aria-selected', 'false')
        })

        const activeItem = items[this.currentFocus]
        if(!activeItem) return

        activeItem.classList.add('active')
        activeItem.setAttribute('aria-selected', 'true')
        this.input.setAttribute('aria-activedescendant', activeItem.id)

        const dropdownTop = this.dropdown.scrollTop
        const dropdownBottom = dropdownTop + this.dropdown.clientHeight
        const itemTop = activeItem.offsetTop
        const itemBottom = itemTop + activeItem.offsetHeight

        if (itemBottom > dropdownBottom) {
            this.dropdown.scrollTop = itemBottom - this.dropdown.clientHeight
        } else if (itemTop < dropdownTop) {
            this.dropdown.scrollTop = itemTop
        }
    }

    clearInput() {
        this.input.value = ''
        this.clearBtn.hidden = true
        this.hideDropdown()
        this.input.focus()
    }


    // =========================================================================
    // GAME ACTIONS
    // =========================================================================

    selectCharacter(char) {
        if (this.isSubmitting) return

        this.clearInput()
        this.submitGuess(char.id)
    }

    async submitGuess(characterId) {
        if(this.isSubmitting) return

        this.isSubmitting = true
        this.input.disabled = true

        try {
            const data = await this._apiPost(`/api/play/${this.slug}/attempt`, { character_id: characterId })

            if(!data) return

            if(data.success) {
                this.guessedIds.add(characterId)
                //this.input.value = ''
                this.clearBtn.hidden = true
                this.enableSurrenderCheck()
                this.appendGuessRow(data)

                if (data.solved) {
                    this.isCompleted = true
                    this.completedData = data.completed_data
                    this.surrenderBtn.hidden = true
                    this.openModal(this.completedData)
                }
            } else {
                showAlert('error', data.message || 'Something went wrong')    
            }
        } catch(e) {
            showAlert('error', 'Error submitting guess')
        } finally {
            this.isSubmitting = false
            if(!this.isCompleted) {
                this.input.disabled = false
                this.input.focus()
            }
        }
    }

    async surrender() {
        if(this.isSubmitting) return

        this.isSubmitting = true
        this.input.disabled = true

        try {
            const data = await this._apiPost(`/api/play/${this.slug}/surrender`)
            if(!data) return

            if (data.success) {
                this.isCompleted   = true
                this.completedData = data.completed_data
                this.surrenderBtn.hidden = true
                this.openModal(this.completedData)
            }
        } catch(e) {
            showAlert('error', 'Error submitting surrender')
        } finally {
            this.isSubmitting = false
            if(!this.isCompleted) {
                this.input.disabled = false
                this.input.focus()
            } 
        }
    }

    enableSurrenderCheck() {
        if(this.guessedIds.size >= 3 && !this.isCompleted) {
            this.surrenderBtn.hidden = false
        }
    }

    appendGuessRow(data, isInitialLoad = false) {
        const attemptData = data.attempt || data
        const character = attemptData.character
        const nameStatusClass = (character.status || 'wrong').toLowerCase()
        const attributes = attemptData.attributes || {}

        const row = document.createElement('tr')
        row.className = 'guess-row'
        if(!isInitialLoad) row.classList.add('animate-row-entry')

        const icon = document.createElement('img')
        icon.className = 'character-icon'
        icon.src = `${this.appConfig?.baseUrl}/assets/img/characters_icons/${this.slug}/${character?.image_url}`
        icon.alt = character.name

        const imageCell = this.createGuessCell('guess-cell cell-image')
        imageCell.append(icon)

        row.append(imageCell, this.createGuessCell(`guess-cell ${nameStatusClass}`, character.name))

         // Dynamic attributes cells generation
        for (const attrData of Object.values(attributes)) {
            const statusClass = (attrData.status || '').toLowerCase()
            row.append(this.createGuessCell(`guess-cell ${statusClass}`, attrData.value ?? ''))
        }

        row.querySelectorAll('.guess-cell').forEach((cell, i) => cell.style.setProperty('--i', i))

        // Last attempt pushed to top of the table
        this.tableBody.prepend(row)
    }

    createGuessCell(className, text = '') {
        const cell = document.createElement('td')
        cell.className = className
        cell.textContent = text

        return cell
    }


    // =========================================================================
    // MODAL
    // =========================================================================

    openModal(completedData) {
        const baseUrl = this.appConfig?.baseUrl || ''
        const char = completedData.correct_char

        this.modalImg.src = char.image_url
            ? `${baseUrl}/assets/img/characters_icons/${this.slug}/${char.image_url}`
            : `${baseUrl}/assets/img/default-avatar.png`
        this.modalImg.alt = char.name
        this.modalTitle.textContent = char.name
        this.modalAttempts.textContent = completedData.attempts_count === undefined
            ? 'You gave up'
            : `Guessed in ${completedData.attempts_count} attempts`

        if(completedData.stats) {
            this.statPlayed.textContent        = completedData.stats.games_played
            this.statAvgAttempts.textContent   = completedData.stats.avg_attempts
            this.statCurrentStreak.textContent = completedData.stats.current_streak
            this.statMaxStreak.textContent     = completedData.stats.max_streak
            this.statSurrenders.textContent    = completedData.stats.surrenders
            this.modalStats.hidden = false
            this.modalGuest.hidden = true
        } else {
            this.modalStats.hidden = true
            this.modalGuest.hidden = false
        }

        this.modal.classList.add('is-open')
        this.previouslyFocused = document.activeElement
        this.modal.focus()
        this.modal.addEventListener('keydown', this.trapFocus)
    }

    closeModal() {
        this.modal.classList.remove('is-open')
        this.modal.removeEventListener('keydown', this.trapFocus)
        this.previouslyFocused?.focus()
        this.modalOpenBtn.hidden = false
    }

    trapFocus = (e) => {
        if(e.key !== 'Tab') return

        const focusable = this.modal.querySelectorAll('button, a, input, [tabindex]:not([tabindex="-1"])')
        const first = focusable[0]
        const last = focusable[focusable.length - 1]

        if(e.shiftKey && document.activeElement === first) {
            e.preventDefault()
            last.focus()
        } else if(!e.shiftKey && document.activeElement === last) {
            e.preventDefault()
            first.focus()
        }
    }


    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    _parseAppConfig() {
        const el = document.getElementById('app-config')
        return el ? JSON.parse(el.textContent) : {}
    }

    _filterAndSortMatches(characters, query) {
        return characters
            .filter(char => {
                const nameParts = char.name.toLowerCase().split(' ')
                return nameParts.some(part => part.startsWith(query))
            })
            .sort((a, b) => {
                const nameA = a.name.toLowerCase()
                const nameB = b.name.toLowerCase()
                const aFirst = nameA.startsWith(query);
                const bFirst = nameB.startsWith(query);

                // 1st priority: First name match first, then last name match
                if (aFirst && !bFirst) return -1;
                if (!aFirst && bFirst) return 1;

                // 2nd priority: When there are more matches on same criteria, sort by alphabetical order
                return nameA.localeCompare(nameB);
            })
    }

    async _apiPost(endpoint, body = null) {
        const response = await fetch(`${this.appConfig?.baseUrl}/${endpoint}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': this.appConfig?.csrfToken
            },
            ...(body && { body: JSON.stringify(body) }),
            keepalive: true
        })

        if (!response.ok) {
            console.error('API error:', await response.text())
            return null
        }
 
        return response.json()
    }
}
 
 
document.addEventListener('DOMContentLoaded', () => {
    const configElement = document.getElementById('game-config')
    if (!configElement) return
 
    try {
        const config = JSON.parse(configElement.textContent)
        configElement.remove()
        new Game(config)
    } catch (e) {
        console.error('Error parsing game config:', e)
    }
})