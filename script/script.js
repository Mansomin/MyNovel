const API = '/api.php';

async function loadProjects() {
    const res = await fetch(API);
    const projects = await res.json();
    const container = document.getElementById('projectsList');
    container.innerHTML = projects.map(p => `
        <div class="project-card">
            <h3>${escapeHtml(p.title)}</h3>
            <p>Обновлён: ${new Date(p.updated_at).toLocaleString()}</p>
            <div class="card-actions">
                <a href="editor.php?id=${p.id}">✏️ Редактировать</a>
                <a href="preview.php?id=${p.id}" target="_blank">👁️ Смотреть</a>
                <button class="delete-btn" data-id="${p.id}">🗑️ Удалить</button>
            </div>
        </div>
    `).join('');
    
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.onclick = async () => {
            if(confirm('Удалить проект?')) {
                await fetch(`${API}/${btn.dataset.id}`, {method: 'DELETE'});
                loadProjects();
            }
        };
    });
}

function escapeHtml(str) {
    return str.replace(/[&<>]/g, function(m) {
        if(m === '&') return '&amp;';
        if(m === '<') return '&lt;';
        if(m === '>') return '&gt;';
        return m;
    });
}

// Модальное окно
const modal = document.getElementById('newProjectModal');
document.getElementById('newProjectBtn').onclick = () => modal.style.display = 'flex';
document.querySelector('.close').onclick = () => modal.style.display = 'none';
window.onclick = (e) => { if(e.target === modal) modal.style.display = 'none'; };

document.getElementById('createProjectBtn').onclick = async () => {
    const title = document.getElementById('projectTitle').value.trim();
    if(!title) return alert('Введите название');
    const template = document.getElementById('projectTemplate').value;
    const res = await fetch(API, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({title, template})
    });
    const data = await res.json();
    modal.style.display = 'none';
    window.location.href = `editor.php?id=${data.id}`;
};

loadProjects();