import io from 'socket.io-client';

const socket = io('http://localhost:3000'); // Reemplaza con la URL de tu servidor Socket.io

export default socket;