/**
 * Lightweight zero-dependency WebSocket client for Laravel Reverb (Pusher Protocol v7).
 * Supports private channels via Laravel `/broadcasting/auth`, CSRF protection,
 * heartbeat ping/pong, and automatic exponential backoff reconnection.
 */
(function (global) {
  'use strict';

  class PogiReverbClient {
    constructor(config) {
      this.key = String(config?.key || '').trim();
      this.host = String(config?.host || global.location.hostname || '127.0.0.1').trim();
      this.port = Number(config?.port || (config?.scheme === 'https' ? 443 : 8080));
      this.scheme = String(config?.scheme || 'http').toLowerCase() === 'https' ? 'wss' : 'ws';
      this.authEndpoint = String(config?.authEndpoint || '/broadcasting/auth');
      this.csrfToken = String(config?.csrfToken || '');
      this.onStateChange = typeof config?.onStateChange === 'function' ? config.onStateChange : () => {};

      this.ws = null;
      this.socketId = null;
      this.connected = false;
      this.closedByUser = false;
      this.reconnectAttempts = 0;
      this.reconnectTimer = null;
      this.pingTimer = null;
      this.channels = new Map(); // channelName -> Map(eventName -> Set(callbacks))
    }

    isEnabled() {
      return this.key.length > 0 && typeof global.WebSocket === 'function';
    }

    connect() {
      if (!this.isEnabled() || this.ws) return;
      this.closedByUser = false;
      const defaultPort = this.scheme === 'wss' ? 443 : 80;
      const portPart = this.port && this.port !== defaultPort ? `:${this.port}` : '';
      const url = `${this.scheme}://${this.host}${portPart}/app/${encodeURIComponent(this.key)}?protocol=7&client=pogi-reverb&version=1.0&flash=false`;

      try {
        this.ws = new global.WebSocket(url);
      } catch {
        this.scheduleReconnect();
        return;
      }

      this.ws.addEventListener('message', (ev) => this.handleFrame(ev.data));
      this.ws.addEventListener('close', () => this.handleClose());
      this.ws.addEventListener('error', () => {
        try { this.ws?.close(); } catch {}
      });
    }

    handleFrame(raw) {
      let frame;
      try {
        frame = JSON.parse(raw);
      } catch {
        return;
      }
      const event = frame?.event;
      let data = frame?.data;
      if (typeof data === 'string') {
        try { data = JSON.parse(data); } catch {}
      }

      if (event === 'pusher:connection_established') {
        this.socketId = data?.socket_id || null;
        this.connected = true;
        this.reconnectAttempts = 0;
        this.onStateChange('connected');
        this.startPing();
        // Resubscribe all registered channels
        for (const ch of this.channels.keys()) {
          this.performSubscribe(ch);
        }
        return;
      }

      if (event === 'pusher:ping') {
        this.sendRaw({ event: 'pusher:pong', data: {} });
        return;
      }

      if (event === 'pusher:error' || event === 'pusher:pong' || event === 'pusher_internal:subscription_succeeded') {
        return;
      }

      const channelName = frame?.channel;
      if (!channelName || !this.channels.has(channelName)) return;
      const handlersMap = this.channels.get(channelName);
      const exact = handlersMap.get(event);
      if (exact) {
        for (const cb of exact) {
          try { cb(data); } catch {}
        }
      }
      // Laravel custom broadcastAs() may arrive with or without leading dot
      const normalized = event?.startsWith('.') ? event.slice(1) : `.${event}`;
      const alt = handlersMap.get(normalized);
      if (alt) {
        for (const cb of alt) {
          try { cb(data); } catch {}
        }
      }
    }

    async performSubscribe(channelName) {
      if (!this.connected || !this.socketId) return;
      if (channelName.startsWith('private-')) {
        try {
          const res = await fetch(this.authEndpoint, {
            method: 'POST',
            credentials: 'same-origin',
            skipGlobalLoading: true,
            headers: {
              'Content-Type': 'application/json',
              Accept: 'application/json',
              'X-CSRF-TOKEN': this.csrfToken,
            },
            body: JSON.stringify({
              socket_id: this.socketId,
              channel_name: channelName,
            }),
          });
          if (!res.ok) return;
          const authData = await res.json();
          if (!authData?.auth) return;
          this.sendRaw({
            event: 'pusher:subscribe',
            data: {
              channel: channelName,
              auth: authData.auth,
            },
          });
        } catch {
          // Silent fallback to polling
        }
      } else {
        this.sendRaw({ event: 'pusher:subscribe', data: { channel: channelName } });
      }
    }

    subscribePrivate(channelName, eventHandlers) {
      const fullName = channelName.startsWith('private-') ? channelName : `private-${channelName}`;
      if (!this.channels.has(fullName)) {
        this.channels.set(fullName, new Map());
      }
      const map = this.channels.get(fullName);
      for (const [ev, cb] of Object.entries(eventHandlers || {})) {
        if (typeof cb !== 'function') continue;
        if (!map.has(ev)) map.set(ev, new Set());
        map.get(ev).add(cb);
      }
      if (this.connected) {
        this.performSubscribe(fullName);
      }
      return fullName;
    }

    unsubscribe(channelName) {
      const fullName = channelName.startsWith('private-') ? channelName : `private-${channelName}`;
      if (!this.channels.has(fullName)) return;
      this.channels.delete(fullName);
      if (this.connected) {
        this.sendRaw({ event: 'pusher:unsubscribe', data: { channel: fullName } });
      }
    }

    sendRaw(payload) {
      if (this.ws && this.ws.readyState === global.WebSocket.OPEN) {
        try {
          this.ws.send(JSON.stringify(payload));
        } catch {}
      }
    }

    startPing() {
      this.stopPing();
      this.pingTimer = global.setInterval(() => {
        this.sendRaw({ event: 'pusher:ping', data: {} });
      }, 25000);
    }

    stopPing() {
      if (this.pingTimer) {
        global.clearInterval(this.pingTimer);
        this.pingTimer = null;
      }
    }

    handleClose() {
      this.stopPing();
      this.ws = null;
      this.socketId = null;
      const wasConnected = this.connected;
      this.connected = false;
      if (wasConnected || this.reconnectAttempts === 0) {
        this.onStateChange('disconnected');
      }
      if (!this.closedByUser) {
        this.scheduleReconnect();
      }
    }

    scheduleReconnect() {
      if (this.reconnectTimer || this.closedByUser) return;
      const delay = Math.min(30000, 1500 * Math.pow(2, this.reconnectAttempts));
      this.reconnectAttempts = Math.min(this.reconnectAttempts + 1, 6);
      this.reconnectTimer = global.setTimeout(() => {
        this.reconnectTimer = null;
        this.connect();
      }, delay);
    }

    disconnect() {
      this.closedByUser = true;
      this.stopPing();
      if (this.reconnectTimer) {
        global.clearTimeout(this.reconnectTimer);
        this.reconnectTimer = null;
      }
      if (this.ws) {
        try { this.ws.close(); } catch {}
        this.ws = null;
      }
      this.connected = false;
      this.onStateChange('disconnected');
    }
  }

  global.PogiReverbClient = PogiReverbClient;
})(window);
