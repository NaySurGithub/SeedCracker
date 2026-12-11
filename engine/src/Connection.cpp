#include "Connection.h"

#ifdef _WIN32
#include <winsock2.h>
#include <ws2tcpip.h>
using socket_t = SOCKET;
static void closeSocket(intptr_t socket) {
    closesocket((socket_t) socket);
}
#else
#include <arpa/inet.h>
#include <netinet/in.h>
#include <sys/socket.h>
#include <sys/time.h>
#include <unistd.h>
using socket_t = int;
static void closeSocket(intptr_t socket) {
    close((socket_t) socket);
}
#endif

namespace {
    // the plugin connects right after starting the engine
    const int ACCEPT_TIMEOUT_SECONDS = 10;
}

Connection::Connection() {
#ifdef _WIN32
    WSADATA data;
    WSAStartup(MAKEWORD(2, 2), &data);
#endif
}

Connection::~Connection() {
    if (mClient != -1)
        closeSocket(mClient);
    if (mListener != -1)
        closeSocket(mListener);
#ifdef _WIN32
    WSACleanup();
#endif
}

bool Connection::accept(uint16_t port) {
    const socket_t listener = socket(AF_INET, SOCK_STREAM, IPPROTO_TCP);
    mListener = (intptr_t) listener;
    sockaddr_in address{};
    address.sin_family = AF_INET;
    address.sin_port = htons(port);
    address.sin_addr.s_addr = htonl(INADDR_LOOPBACK);
    if (bind(listener, (sockaddr *) &address, sizeof(address)) != 0 || listen(listener, 1) != 0)
        return false;

    fd_set set;
    FD_ZERO(&set);
    FD_SET(listener, &set);
    timeval timeout{ACCEPT_TIMEOUT_SECONDS, 0};
    if (select((int) listener + 1, &set, nullptr, nullptr, &timeout) <= 0)
        return false;
    mClient = (intptr_t)::accept(listener, nullptr, nullptr);
    return mClient != -1;
}

bool Connection::readLine(std::string &line) {
    for (;;) {
        const size_t end = mBuffer.find('\n');
        if (end != std::string::npos) {
            line = mBuffer.substr(0, end);
            mBuffer.erase(0, end + 1);
            return true;
        }
        char chunk[4096];
        const int read = recv((socket_t) mClient, chunk, sizeof(chunk), 0);
        if (read <= 0)
            return false;
        mBuffer.append(chunk, read);
    }
}

bool Connection::writeLine(const std::string &line) {
    const std::string bytes = line + "\n";
    size_t sent = 0;
    while (sent < bytes.size()) {
        const int written = send((socket_t) mClient, bytes.data() + sent, (int) (bytes.size() - sent), 0);
        if (written <= 0)
            return false;
        sent += written;
    }
    return true;
}
