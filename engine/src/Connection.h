#pragma once

#include <cstdint>
#include <string>

// the one tcp connection the plugin opens to 127.0.0.1, line by line
class Connection {
public:
    Connection();
    ~Connection();

    Connection(const Connection &) = delete;
    Connection &operator=(const Connection &) = delete;

    // listens on 127.0.0.1 and waits for the plugin, giving up after a few seconds
    bool accept(uint16_t port);

    bool readLine(std::string &line);

    bool writeLine(const std::string &line);

private:
    intptr_t mListener = -1;
    intptr_t mClient = -1;
    std::string mBuffer;
};
