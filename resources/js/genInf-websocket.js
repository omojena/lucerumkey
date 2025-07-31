import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// Configure Laravel Echo
window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'pusher',
    key: process.env.MIX_PUSHER_APP_KEY,
    cluster: process.env.MIX_PUSHER_APP_CLUSTER,
    forceTLS: false,
    wsHost: window.location.hostname,
    wsPort: 6001,
    forceTLS: false,
    disableStats: true,
});

// Subscribe to the genInf_channel
const genInfChannel = window.Echo.channel('genInf_channel');

// Listen for GenInfCrudEvent
genInfChannel.listen('GenInfCrudEvent', (e) => {
    console.log('GenInfCrudEvent received:', e);
    
    const { Operacion, Modelo, Data } = e;
    
    // Handle different operations
    switch (Operacion) {
        case 'CREATE':
            handleCreate(Modelo, Data);
            break;
        case 'UPDATE':
            handleUpdate(Modelo, Data);
            break;
        case 'DELETE':
            handleDelete(Modelo, Data);
            break;
        default:
            console.warn('Unknown operation:', Operacion);
    }
});

// Event handlers
function handleCreate(model, data) {
    console.log(`${model} created:`, data);
    // Add your custom logic here
    // For example, update UI, show notifications, etc.
    
    // Example: Show success notification
    if (typeof showNotification === 'function') {
        showNotification(`${model} created successfully`, 'success');
    }
}

function handleUpdate(model, data) {
    console.log(`${model} updated:`, data);
    // Add your custom logic here
    
    // Example: Show success notification
    if (typeof showNotification === 'function') {
        showNotification(`${model} updated successfully`, 'success');
    }
}

function handleDelete(model, data) {
    console.log(`${model} deleted:`, data);
    // Add your custom logic here
    
    // Example: Show success notification
    if (typeof showNotification === 'function') {
        showNotification(`${model} deleted successfully`, 'success');
    }
}

// Export for use in other modules
export { genInfChannel }; 