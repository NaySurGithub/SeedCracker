// seedcracker-engine: answers locate requests from the SeedCracker plugin, one request per line, one json answer
// per line. With --port, over one tcp connection on 127.0.0.1 (the plugin's: reading a socket never blocks the game,
// a pipe does on Windows) and the engine exits when it closes; without, on stdin and stdout.
//
//   structure <seed> <dimension> <name> <x> <z>
//   biome <seed> <dimension> <name> <x> <y> <z>
//   names
//
// dimension is 0 (overworld), 1 (nether) or 2 (the end).

#include "Locator.h"
#include "Connection.h"

#include <iostream>
#include <memory>
#include <sstream>
#include <string>

namespace {
    std::string quote(const std::string &text) {
        std::string out = "\"";
        for (char c: text) {
            if (c == '"' || c == '\\')
                out += '\\';
            out += c;
        }
        return out + "\"";
    }

    std::string list(const std::vector<std::string> &values) {
        std::string out = "[";
        for (size_t i = 0; i < values.size(); ++i)
            out += (i == 0 ? "" : ",") + quote(values[i]);
        return out + "]";
    }

    std::string found(const LocateResult &result) {
        return "{\"ok\":true,\"x\":" + std::to_string(result.x) + ",\"y\":" + std::to_string(result.y) +
               ",\"z\":" + std::to_string(result.z) + "}";
    }

    std::string error(const std::string &message) {
        return "{\"ok\":false,\"error\":" + quote(message) + "}";
    }

    class Session {
    public:
        std::string answer(const std::string &line) {
            std::istringstream in(line);
            std::string command;
            in >> command;
            if (command == "names")
                return "{\"ok\":true,\"structures\":" + list(Locator::structureNames()) +
                       ",\"biomes\":" + list(Locator::biomeNames()) + "}";

            int64_t seed = 0;
            int32_t dimension = 0;
            std::string name;
            int32_t x = 0, y = 0, z = 0;
            if (command == "structure") {
                if (!(in >> seed >> dimension >> name >> x >> z))
                    return error("usage: structure <seed> <dimension> <name> <x> <z>");
                const auto home = Locator::structureDimension(name);
                if (!home)
                    return error("unknown structure");
                if (*home != (DimensionType) dimension)
                    return error("wrong dimension");
                const auto result = _locator(seed).structure(name, *home, x, z);
                return result ? found(*result) : error("not found");
            }
            if (command == "biome") {
                if (!(in >> seed >> dimension >> name >> x >> y >> z))
                    return error("usage: biome <seed> <dimension> <name> <x> <y> <z>");
                const auto result = _locator(seed).biome(name, (DimensionType) dimension, x, y, z);
                return result ? found(*result) : error("not found");
            }
            return error("unknown command");
        }

    private:
        Locator &_locator(int64_t seed) {
            if (mLocator == nullptr || mSeed != seed) {
                mLocator = std::make_unique<Locator>(seed);
                mSeed = seed;
            }
            return *mLocator;
        }

        std::unique_ptr<Locator> mLocator;
        int64_t mSeed = 0;
    };
}

namespace {
    std::string answerSafely(Session &session, std::string line) {
        if (!line.empty() && line.back() == '\r')
            line.pop_back();
        if (line.empty())
            return {};
        try {
            return session.answer(line);
        } catch (const std::exception &exception) {
            return error(exception.what());
        }
    }
}

int main(int argc, char **argv) {
    Session session;
    if (argc == 3 && std::string(argv[1]) == "--port") {
        Connection connection;
        if (!connection.accept((uint16_t) std::stoi(argv[2])))
            return 1;
        std::string line;
        while (connection.readLine(line)) {
            const std::string reply = answerSafely(session, line);
            if (!reply.empty() && !connection.writeLine(reply))
                break;
        }
        return 0;
    }

    std::ios::sync_with_stdio(false);
    std::string line;
    while (std::getline(std::cin, line)) {
        const std::string reply = answerSafely(session, line);
        if (!reply.empty())
            std::cout << reply << std::endl;
    }
    return 0;
}
