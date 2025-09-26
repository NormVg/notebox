document.addEventListener('DOMContentLoaded', function() {
    loadNotes();
    
    document.getElementById('noteForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const form = document.getElementById('noteForm');
        const isEditing = form.hasAttribute('data-editing-id');
        
        if (isEditing) {
            const id = form.getAttribute('data-editing-id');
            updateNote(id);
        } else {
            saveNote();
        }
    });
});

function loadNotes() {
    fetch('api.php?action=get')
        .then(response => response.json())
        .then(data => {
            displayNotes(data);
        })
        .catch(error => {
            console.log('Error loading notes:', error);
        });
}

function displayNotes(notes) {
    const container = document.getElementById('notesContainer');
    
    if (notes.length === 0) {
        container.innerHTML = '<div class="empty-message">No notes yet! Add your first note above.</div>';
        return;
    }
    
    container.innerHTML = '';
    
    notes.forEach(note => {
        const noteDiv = document.createElement('div');
        noteDiv.className = 'note-item';
        noteDiv.innerHTML = `
            <div class="note-actions">
                <button class="edit-btn" onclick="editNote(${note.id})">Edit</button>
                <button class="delete-btn" onclick="deleteNote(${note.id})">Delete</button>
            </div>
            <div class="note-title">${note.title}</div>
            <div class="note-date">${new Date(note.timestamp).toLocaleString()}</div>
            <div class="note-content">${note.content}</div>
            ${note.image ? `<img src="${note.image}" class="note-image" alt="Note image">` : ''}
        `;
        container.appendChild(noteDiv);
    });
}

function saveNote() {
    const title = document.getElementById('noteTitle').value;
    const content = document.getElementById('noteContent').value;
    const fileInput = document.getElementById('noteFile');
    
    if (content.length > 10000) {
        alert('Note content is too long! Please keep it under 10,000 characters.');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'save');
    formData.append('title', title);
    formData.append('content', content);
    
    if (fileInput.files[0]) {
        formData.append('image', fileInput.files[0]);
    }
    
    fetch('api.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('noteForm').reset();
            loadNotes();
        } else {
            alert('Error saving note: ' + data.message);
        }
    })
    .catch(error => {
        console.log('Error saving note:', error);
        alert('Error saving note');
    });
}

function editNote(id) {
    fetch('api.php?action=get&id=' + id)
        .then(response => response.json())
        .then(data => {
            if (data.length > 0) {
                const note = data[0];
                document.getElementById('noteTitle').value = note.title;
                document.getElementById('noteContent').value = note.content;
                
                const form = document.getElementById('noteForm');
                const submitBtn = document.querySelector('button[type="submit"]');
                
                form.setAttribute('data-editing-id', id);
                submitBtn.textContent = 'Update Note';
                submitBtn.setAttribute('data-editing', 'true');
            }
        })
        .catch(error => {
            console.log('Error loading note for edit:', error);
        });
}

function updateNote(id) {
    const title = document.getElementById('noteTitle').value;
    const content = document.getElementById('noteContent').value;
    const fileInput = document.getElementById('noteFile');
    
    if (content.length > 10000) {
        alert('Note content is too long! Please keep it under 10,000 characters.');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'update');
    formData.append('id', id);
    formData.append('title', title);
    formData.append('content', content);
    
    if (fileInput.files[0]) {
        formData.append('image', fileInput.files[0]);
    }
    
    fetch('api.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('noteForm').reset();
            document.getElementById('noteForm').removeAttribute('data-editing-id');
            document.querySelector('button[type="submit"]').textContent = 'Save Note';
            document.querySelector('button[type="submit"]').removeAttribute('data-editing');
            loadNotes();
        } else {
            alert('Error updating note: ' + data.message);
        }
    })
    .catch(error => {
        console.log('Error updating note:', error);
        alert('Error updating note');
    });
}

function deleteNote(id) {
    if (confirm('Are you sure you want to delete this note?')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        fetch('api.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadNotes();
            } else {
                alert('Error deleting note: ' + data.message);
            }
        })
        .catch(error => {
            console.log('Error deleting note:', error);
            alert('Error deleting note');
        });
    }
}
