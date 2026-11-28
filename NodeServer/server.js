import express from 'express';
import http from 'http';
import path from 'path';
import { fileURLToPath } from 'url';
import { Server } from 'socket.io';

const app = express();
const server = http.createServer(app);
const directoryName = path.dirname(fileURLToPath(import.meta.url));

app.use(express.json());
app.use(express.static(path.join(directoryName, 'public')));

const io = new Server(server, {
    cors: {
        origin: '*'
    }
});


io.on('connection', (socket) => {

    const room = socket.handshake.auth.room;

    socket.join(room);

    console.log(`Connected to room: ${room}`);

    socket.on('disconnect', () => {
        console.log('Disconnected:', socket.id);
    });

});

app.post('/send-event', (req, res) => {
  console.log('Received request to send event:', req.body);
    const { wensh_ids, event, data,room } = req.body;

    if(event == 'receive_offer'){
    if (!wensh_ids?.length || !event) {
            return res.status(400).json({
                success: false,
                message: 'Wensh IDs and event are required'
            });
        }
    }

    console.log('Rertewrtrewtfret');
    if(event == 'receive_offer'){
            const rooms = wensh_ids.map(id => `wensh_${id}`);
            io.to(rooms).emit(event, data);
            console.log(`Sending event: ${event} to rooms: ${rooms} with data:`, data);
    }
    else{
        const targetroom = room;
        io.to(targetroom).emit(event, data);
            console.log(`Sending event: ${event} to room: ${targetroom} with data:`, data);

    }



    return res.json({
        success: true,
        message: 'Event sent successfully',
    });
});

server.listen(3000, () => {
    console.log('Server running on port 3000');
});
