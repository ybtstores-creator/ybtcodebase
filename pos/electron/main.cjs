const { app, BrowserWindow } = require('electron');
const path = require('node:path');

function createWindow() {
  const win = new BrowserWindow({
    width: 1440, height: 940, minWidth: 1050, minHeight: 720,
    backgroundColor: '#f6f8f5',
    title: 'YBT STORES POS',
    webPreferences: { contextIsolation: true, nodeIntegration: false, sandbox: true }
  });
  if (!app.isPackaged) win.loadURL('http://localhost:5173');
  else win.loadFile(path.join(__dirname, '../dist/index.html'));
}
app.whenReady().then(() => {
  if (process.env.VITE_DEV_SERVER_URL) process.env.VITE_DEV_SERVER_URL = 'http://localhost:5173';
  createWindow();
  app.on('activate', () => { if (BrowserWindow.getAllWindows().length === 0) createWindow(); });
});
app.on('window-all-closed', () => { if (process.platform !== 'darwin') app.quit(); });
