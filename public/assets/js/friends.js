import { showAlert } from "./utils/alerts.js";

const config = JSON.parse(document.getElementById('app-config').textContent)

document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', e => {
        if(!confirm(form.dataset.confirm)) e.preventDefault()
    })
})

const input = document.getElementById('friend-search')
const list = document.getElementById('friend-results')
const status = document.getElementById('friend-search-status')

const LABELS = { none: 'Add', received: 'Accept', sent: 'Request sent', friends: 'Friends', unavailable: 'Unavailable' }

let timer = null
let controller = null

input?.addEventListener('input', () => {
    clearTimeout(timer)
    controller?.abort()
    list.replaceChildren()
    status.textContent = ''

    const query = input.value.trim()
    if(query.length < 3) return

    timer = setTimeout(() => search(query), 300)
})

async function search(query) {
    controller = new AbortController()
    try {
        const url = `${config.baseUrl}/api/friends/search?q=${encodeURIComponent(query)}`
        const response = await fetch(url, { signal: controller.signal, headers: { 'Accept': 'application/json' } })
        const data = await response.json()
        if(!response.ok || !data.success) throw new Error(data.message)

        status.textContent = data.results.length ? '' : 'No users found.'
        list.replaceChildren(...data.results.map(createRow))
    } catch(e) {
        if(e.name !== 'AbortError') status.textContent = e.message || 'Something went wrong.'
    }
}

function createRow(user) {
    const row = document.createElement('li')
    row.className = 'friend-row'

    const avatar = document.createElement('img')
    const file = user.user_icon_url ? `avatars/${encodeURIComponent(user.user_icon_url)}` : 'default-avatar.svg'
    avatar.src = `${config.baseUrl}/assets/img/${file}`
    avatar.alt = ''
    avatar.className = 'friend-avatar'

    const name = document.createElement('span')
    name.className = 'friend-name'
    name.textContent = user.username

    const button = document.createElement('button')
    button.type = 'button'
    setRelation(button, user.relation)
    button.addEventListener('click', () => add(user.username, button))

    row.append(avatar, name, button)
    return row
}

// "Add" and "Accept" are the only clickable states
function setRelation(button, relation) {
    const actionable = relation === 'none' || relation === 'received'
    button.textContent = LABELS[relation]
    button.disabled = !actionable
    button.className = `btn ${actionable ? 'btn-primary' : 'btn-ghost'}`
}

async function add(username, button) {
    button.disabled = true
    try {
        const response = await fetch(`${config.baseUrl}/api/friends`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': config.csrfToken
            },
            body: JSON.stringify({ username })
        })
        const data = await response.json()
        if(!response.ok || !data.success) throw new Error(data.message)

        setRelation(button, data.relation)
    } catch(e) {
        button.disabled = false
        showAlert('error', e.message || 'Something went wrong.')
    }
}
